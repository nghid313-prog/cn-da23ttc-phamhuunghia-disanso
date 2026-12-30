<?php
/** Giới hạn video chừa dung lượng cho phần multipart của POST. */
function videoIniBytes(string $value): int {
    $number = (float)$value;
    $unit = strtolower(substr(trim($value), -1));
    if ($unit === 'g') $number *= 1024 * 1024 * 1024;
    elseif ($unit === 'm') $number *= 1024 * 1024;
    elseif ($unit === 'k') $number *= 1024;
    return (int)$number;
}

function videoUploadLimitBytes(): int {
    $ceiling = 38 * 1024 * 1024;
    foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
        $configured = videoIniBytes((string)ini_get($setting));
        if ($configured > 0) $ceiling = min($ceiling, $configured - 1024 * 1024);
    }
    return max(0, $ceiling);
}

/** Đọc box ISO BMFF trong giới hạn tập tin; không nạp cả video vào bộ nhớ. */
function videoBoxes($handle, int $start, int $end): ?array {
    $boxes = [];
    for ($offset = $start; $offset < $end;) {
        if ($end - $offset < 8 || fseek($handle, $offset) !== 0) return null;
        $header = fread($handle, 8);
        if (strlen($header) !== 8) return null;
        $size = unpack('N', substr($header, 0, 4))[1];
        $type = substr($header, 4, 4);
        $headerSize = 8;
        if ($size === 1) {
            $large = fread($handle, 8);
            if (strlen($large) !== 8) return null;
            $parts = unpack('Nhigh/Nlow', $large);
            if ($parts['high'] !== 0) return null;
            $size = $parts['low'];
            $headerSize = 16;
        } elseif ($size === 0) {
            $size = $end - $offset;
        }
        if ($size < $headerSize || $size > $end - $offset || !preg_match('/^[\x20-\x7e]{4}$/', $type)) return null;
        $boxes[] = ['type'=>$type, 'start'=>$offset + $headerSize, 'end'=>$offset + $size];
        $offset += $size;
        if (count($boxes) > 10000) return null;
    }
    return $boxes;
}

function videoFindBox(array $boxes, string $type): ?array {
    foreach ($boxes as $box) if ($box['type'] === $type) return $box;
    return null;
}

function videoDescriptor(string $bytes, int &$cursor): ?array {
    if ($cursor >= strlen($bytes)) return null;
    $tag = ord($bytes[$cursor++]);
    $length = 0;
    $ended = false;
    for ($i = 0; $i < 4; $i++) {
        if ($cursor >= strlen($bytes)) return null;
        $part = ord($bytes[$cursor++]);
        $length = ($length << 7) | ($part & 0x7f);
        if (($part & 0x80) === 0) { $ended = true; break; }
    }
    if (!$ended || $length > strlen($bytes) - $cursor) return null;
    return ['tag'=>$tag, 'start'=>$cursor, 'end'=>$cursor + $length];
}

function videoHasAacLc($handle, array $esds): bool {
    $length = $esds['end'] - $esds['start'];
    if ($length < 24 || $length > 4096 || fseek($handle, $esds['start']) !== 0) return false;
    $bytes = fread($handle, $length);
    if (strlen($bytes) !== $length) return false;
    $cursor = 4; // version + flags
    $es = videoDescriptor($bytes, $cursor);
    if (!$es || $es['tag'] !== 3 || $es['end'] - $es['start'] < 3) return false;
    $cursor = $es['start'] + 2;
    $flags = ord($bytes[$cursor++]);
    if ($flags & 0x80) $cursor += 2;
    if ($flags & 0x40) {
        if ($cursor >= $es['end']) return false;
        $cursor += 1 + ord($bytes[$cursor]);
    }
    if ($flags & 0x20) $cursor += 2;
    if ($cursor >= $es['end']) return false;
    $decoder = videoDescriptor($bytes, $cursor);
    if (!$decoder || $decoder['tag'] !== 4 || $decoder['end'] - $decoder['start'] < 15 ||
        ord($bytes[$decoder['start']]) !== 0x40) return false;
    $cursor = $decoder['start'] + 13;
    $specific = videoDescriptor($bytes, $cursor);
    if (!$specific || $specific['tag'] !== 5 || $specific['end'] - $specific['start'] < 2) return false;
    return (ord($bytes[$specific['start']]) >> 3) === 2; // AAC-LC
}

/** Chỉ nhận MP4 thường có video AVC/H.264 và audio AAC hoặc không có audio. */
function isBrowserPlayableMp4(string $path): bool {
    $size = filesize($path);
    if ($size === false || $size < 128) return false;
    $handle = fopen($path, 'rb');
    if (!$handle) return false;
    try {
        $top = videoBoxes($handle, 0, $size);
        $mdat = $top ? videoFindBox($top, 'mdat') : null;
        if (!$top || $top[0]['type'] !== 'ftyp' || $top[0]['end'] - $top[0]['start'] < 8 ||
            !$mdat || $mdat['end'] - $mdat['start'] < 1) return false;
        $moov = videoFindBox($top, 'moov');
        if (!$moov) return false;
        $tracks = videoBoxes($handle, $moov['start'], $moov['end']);
        if (!$tracks) return false;
        $hasVideo = false;
        foreach ($tracks as $track) {
            if ($track['type'] !== 'trak') continue;
            $trackBoxes = videoBoxes($handle, $track['start'], $track['end']);
            $mdia = $trackBoxes ? videoFindBox($trackBoxes, 'mdia') : null;
            if (!$mdia) return false;
            $mediaBoxes = videoBoxes($handle, $mdia['start'], $mdia['end']);
            $handler = $mediaBoxes ? videoFindBox($mediaBoxes, 'hdlr') : null;
            $minf = $mediaBoxes ? videoFindBox($mediaBoxes, 'minf') : null;
            if (!$handler || !$minf || $handler['end'] - $handler['start'] < 12 || fseek($handle, $handler['start'] + 8) !== 0) return false;
            $kind = fread($handle, 4);
            if (!in_array($kind, ['vide', 'soun'], true)) continue;
            $minfBoxes = videoBoxes($handle, $minf['start'], $minf['end']);
            $stbl = $minfBoxes ? videoFindBox($minfBoxes, 'stbl') : null;
            $sampleBoxes = $stbl ? videoBoxes($handle, $stbl['start'], $stbl['end']) : null;
            $stsd = $sampleBoxes ? videoFindBox($sampleBoxes, 'stsd') : null;
            if (!$stsd || $stsd['end'] - $stsd['start'] < 16 || fseek($handle, $stsd['start']) !== 0) return false;
            $prefix = fread($handle, 8);
            if (strlen($prefix) !== 8 || unpack('N', substr($prefix, 4, 4))[1] < 1) return false;
            $entries = videoBoxes($handle, $stsd['start'] + 8, $stsd['end']);
            if (!$entries || count($entries) !== 1) return false;
            $entry = $entries[0];
            if ($kind === 'vide') {
                if ($entry['type'] !== 'avc1' || $entry['end'] - $entry['start'] < 86) return false;
                $config = videoBoxes($handle, $entry['start'] + 78, $entry['end']);
                $avc = $config ? videoFindBox($config, 'avcC') : null;
                if (!$avc || $avc['end'] - $avc['start'] < 7 || fseek($handle, $avc['start']) !== 0) return false;
                $configuration = fread($handle, 4);
                if (strlen($configuration) !== 4 || ord($configuration[0]) !== 1 ||
                    !in_array(ord($configuration[1]), [66, 77, 100], true) || ord($configuration[3]) > 52) return false;
                $hasVideo = true;
            } else {
                if ($entry['type'] !== 'mp4a' || $entry['end'] - $entry['start'] < 36) return false;
                $config = videoBoxes($handle, $entry['start'] + 28, $entry['end']);
                $esds = $config ? videoFindBox($config, 'esds') : null;
                if (!$esds || !videoHasAacLc($handle, $esds)) return false;
            }
        }
        return $hasVideo;
    } finally {
        fclose($handle);
    }
}
