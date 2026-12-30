<?php
/** Viettel AI TTS helpers. The API token is read only inside PHP. */

final class ViettelTtsFailure extends RuntimeException {
    public function __construct(string $message, public readonly int $httpStatus = 503) {
        parent::__construct($message);
    }
}

function viettelTtsVoice(): string {
    $voice = trim((string)(getenv('VIETTEL_TTS_VOICE') ?: 'hcm-diemmy'));
    if (!preg_match('/^[a-z0-9-]{3,50}$/', $voice)) {
        throw new ViettelTtsFailure('Cấu hình giọng đọc Viettel AI không hợp lệ.');
    }
    return $voice;
}

function viettelTtsProviderError(int $code): ViettelTtsFailure {
    if ($code === 401) return new ViettelTtsFailure('Viettel AI từ chối token cấu hình. Vui lòng liên hệ quản trị viên.');
    if (in_array($code, [402, 403, 429], true)) {
        return new ViettelTtsFailure('Viettel AI từ chối yêu cầu hoặc đã hết hạn mức ký tự. Vui lòng liên hệ quản trị viên.');
    }
    if ($code === 400) return new ViettelTtsFailure('Viettel AI không chấp nhận đoạn văn cần đọc. Vui lòng liên hệ quản trị viên.');
    return new ViettelTtsFailure('Dịch vụ giọng đọc Viettel AI đang gặp lỗi. Vui lòng thử lại sau.');
}

/** Keep all words and punctuation, splitting at paragraph, sentence, then word boundaries. */
function viettelTtsChunks(array $parts, int $limit = 280): array {
    if ($limit < 50) throw new InvalidArgumentException('Chunk limit is too small.');
    $pieces = [];
    foreach ($parts as $part) {
        $part = trim((string)$part);
        if ($part === '') continue;
        $sentences = preg_split('/(?<=[.!?])\s+/u', $part) ?: [$part];
        $current = '';
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') continue;
            if (mb_strlen($sentence) > $limit) {
                if ($current !== '') { $pieces[] = $current; $current = ''; }
                $words = preg_split('/\s+/u', $sentence) ?: [$sentence];
                $wordLine = '';
                foreach ($words as $word) {
                    while (mb_strlen($word) > $limit) {
                        if ($wordLine !== '') { $pieces[] = $wordLine; $wordLine = ''; }
                        $pieces[] = mb_substr($word, 0, $limit);
                        $word = mb_substr($word, $limit);
                    }
                    if ($word === '') continue;
                    $candidate = $wordLine === '' ? $word : $wordLine . ' ' . $word;
                    if (mb_strlen($candidate) > $limit) {
                        $pieces[] = $wordLine;
                        $wordLine = $word;
                    } else {
                        $wordLine = $candidate;
                    }
                }
                if ($wordLine !== '') $pieces[] = $wordLine;
                continue;
            }
            $candidate = $current === '' ? $sentence : $current . ' ' . $sentence;
            if (mb_strlen($candidate) > $limit) {
                $pieces[] = $current;
                $current = $sentence;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') $pieces[] = $current;
    }

    $chunks = [];
    $current = '';
    foreach ($pieces as $piece) {
        $candidate = $current === '' ? $piece : $current . "\n" . $piece;
        if ($current !== '' && mb_strlen($candidate) > $limit) {
            $chunks[] = $current;
            $current = $piece;
        } else {
            $current = $candidate;
        }
    }
    if ($current !== '') $chunks[] = $current;
    return $chunks;
}

/** Returns MP3 bytes. Provider failures expose no token or raw provider response. */
function viettelTtsSynthesize(string $text, string $voice): string {
    $token = (string)(getenv('VIETTEL_TTS_TOKEN') ?: '');
    if ($token === '') throw new ViettelTtsFailure('Chưa cấu hình token Viettel AI trên máy chủ.');
    $payload = json_encode([
        'text' => $text,
        'voice' => $voice,
        'speed' => 1.0,
        'tts_return_option' => 3,
        'token' => $token,
        'without_filter' => false,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $curl = curl_init('https://viettelai.vn/tts/speech_synthesis');
    if ($curl === false) throw new ViettelTtsFailure('Không thể khởi tạo kết nối Viettel AI.');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: audio/mpeg, application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($body === false) throw new ViettelTtsFailure('Không thể kết nối Viettel AI. Vui lòng thử lại sau.');
    if ($status !== 200) throw viettelTtsProviderError($status);
    if (str_starts_with(ltrim($body), '{')) {
        $result = json_decode($body, true);
        if (is_array($result) && isset($result['code'])) {
            throw viettelTtsProviderError((int)$result['code']);
        }
    }
    if (strlen($body) < 1000 || strlen($body) > 20 * 1024 * 1024) {
        throw new ViettelTtsFailure('Viettel AI không trả về tệp âm thanh hợp lệ.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($body);
    if (!in_array($mime, ['audio/mpeg', 'audio/mp3'], true)) {
        throw new ViettelTtsFailure('Viettel AI không trả về tệp MP3 hợp lệ.');
    }
    return $body;
}

function viettelTtsJoinMp3(array $files, string $destination): void {
    if (count($files) === 1) {
        if (!copy($files[0], $destination)) throw new ViettelTtsFailure('Không thể lưu âm thanh đã tạo.');
        return;
    }
    $playlist = dirname($destination) . '/segments.txt';
    $lines = array_map(static fn(string $file): string => "file '" . basename($file) . "'", $files);
    if (file_put_contents($playlist, implode("\n", $lines) . "\n") === false) {
        throw new ViettelTtsFailure('Không thể chuẩn bị các đoạn âm thanh.');
    }
    $pipes = [];
    $process = proc_open([
        '/usr/bin/ffmpeg', '-hide_banner', '-loglevel', 'error', '-f', 'concat', '-safe', '0',
        '-i', $playlist, '-c', 'copy', '-y', $destination,
    ], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($process)) throw new ViettelTtsFailure('Không thể ghép các đoạn âm thanh.');
    fclose($pipes[0]);
    stream_get_contents($pipes[1]); fclose($pipes[1]);
    stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($process) !== 0 || !is_file($destination) || filesize($destination) < 1000) {
        throw new ViettelTtsFailure('Không thể ghép các đoạn âm thanh.');
    }
}
