<?php
/** External video metadata only. No network access, downloads or embedding. */
function linkedVideosDecode($value): array {
    if (is_array($value)) return $value;
    if (!is_string($value) || $value === '') return [];
    $decoded = json_decode($value, true);
    return is_array($decoded) && array_is_list($decoded) ? $decoded : [];
}

function linkedVideosValidate($value, array $existing = []): array {
    if (!is_array($value) || !array_is_list($value) || count($value) > 20) {
        throw new InvalidArgumentException('Video liên kết phải là danh sách tối đa 20 video.');
    }
    $result = []; $urls = [];
    foreach ($value as $index => $row) {
        if (!is_array($row)) throw new InvalidArgumentException('Thông tin video liên kết không hợp lệ.');
        $video = [];
        foreach (['url' => 2048, 'title' => 255, 'source' => 255, 'caption' => 2000] as $key => $limit) {
            $field = $row[$key] ?? '';
            if (!is_string($field)) throw new InvalidArgumentException('Thông tin video phải là văn bản.');
            $field = trim($field);
            if (mb_strlen($field) > $limit) throw new InvalidArgumentException('Thông tin video vượt độ dài cho phép.');
            $video[$key] = $field;
        }
        $url = parse_url($video['url']);
        if (!filter_var($video['url'], FILTER_VALIDATE_URL) || !$url ||
            strtolower($url['scheme'] ?? '') !== 'https' || empty($url['host']) ||
            isset($url['user']) || isset($url['pass']) || preg_match('/[\x00-\x20\x7f]/', $video['url'])) {
            throw new InvalidArgumentException('URL video phải là liên kết HTTPS hợp lệ, không chứa thông tin đăng nhập.');
        }
        if (isset($urls[$video['url']])) throw new InvalidArgumentException('URL video liên kết bị trùng.');
        $urls[$video['url']] = true;
        $date = $row['published_date'] ?? null;
        if ($date === '') $date = null;
        if ($date !== null) {
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))
                throw new InvalidArgumentException('Ngày đăng video phải có dạng năm-tháng-ngày.');
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date)
                throw new InvalidArgumentException('Ngày đăng video không hợp lệ.');
        }
        $video['published_date'] = $date;
        // Historical metadata is retained by URL, never trusted from submitted JSON.
        foreach ($existing as $old) {
            if (($old['url'] ?? '') === $video['url'] && isset($old['legacy_metadata'])) {
                $video['legacy_metadata'] = $old['legacy_metadata'];
                break;
            }
        }
        $result[] = $video;
    }
    return $result;
}
