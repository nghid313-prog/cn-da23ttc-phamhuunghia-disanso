<?php
/**
 * Helper gửi email văn bản thuần qua SMTP dùng chung cấu hình môi trường SMTP_*.
 * Không ghi mật khẩu hoặc thông tin nhạy cảm vào thông báo lỗi.
 */

class HeritageMailException extends RuntimeException {}

function heritageSafeMailError(Throwable $e): string {
    $message = $e instanceof HeritageMailException
        ? $e->getMessage()
        : 'Không thể gửi email do lỗi kỹ thuật tạm thời.';
    $message = trim(preg_replace('/\s+/', ' ', $message));
    if ($message === '') {
        $message = 'Không thể gửi email do lỗi kỹ thuật tạm thời.';
    }
    return mb_substr($message, 0, 500, 'UTF-8');
}

function heritageSmtpRead($socket): int {
    $line = '';
    do {
        $line = fgets($socket, 2048);
        if ($line === false) {
            $meta = stream_get_meta_data($socket);
            if (!empty($meta['timed_out'])) {
                throw new HeritageMailException('Hết thời gian chờ phản hồi từ máy chủ gửi email.');
            }
            throw new HeritageMailException('Kết nối tới máy chủ gửi email bị ngắt đột ngột.');
        }
    } while (strlen($line) > 3 && $line[3] === '-');
    return (int)substr($line, 0, 3);
}

function heritageSmtpCommand($socket, string $command, array $accepted, string $errorLabel): void {
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new HeritageMailException('Không thể gửi lệnh tới máy chủ email (' . $errorLabel . ').');
    }
    $code = heritageSmtpRead($socket);
    if (!in_array($code, $accepted, true)) {
        throw new HeritageMailException($errorLabel . ' (mã SMTP ' . $code . ').');
    }
}

function heritageSendPlainTextMail(string $to, string $subject, string $body): void {
    $to = trim($to);
    if ($to === '' || preg_match('/[\r\n\0]/', $to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new HeritageMailException('Địa chỉ email người nhận không hợp lệ.');
    }

    $host = trim((string)(getenv('SMTP_HOST') ?: ''));
    $port = (int)(getenv('SMTP_PORT') ?: 0);
    $from = trim((string)(getenv('SMTP_FROM_EMAIL') ?: ''));
    $tls = strtolower(trim((string)(getenv('SMTP_TLS') ?: 'none')));

    if (
        $host === '' ||
        preg_match('/[\r\n\0\s]/', $host) ||
        $port < 1 ||
        $port > 65535 ||
        preg_match('/[\r\n\0]/', $from) ||
        !filter_var($from, FILTER_VALIDATE_EMAIL) ||
        !in_array($tls, ['none', 'starttls', 'ssl'], true)
    ) {
        throw new HeritageMailException('Cấu hình máy chủ gửi email (SMTP) chưa đầy đủ hoặc không hợp lệ.');
    }

    $username = (string)(getenv('SMTP_USERNAME') ?: '');
    if ($username !== '' && $tls === 'none') {
        throw new HeritageMailException('Cấu hình xác thực SMTP yêu cầu mã hóa TLS.');
    }

    $socket = @stream_socket_client(
        ($tls === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT
    );
    if (!$socket) {
        throw new HeritageMailException('Không thể kết nối tới máy chủ gửi email (SMTP).');
    }
    stream_set_timeout($socket, 10);

    try {
        if (heritageSmtpRead($socket) !== 220) {
            throw new HeritageMailException('Máy chủ gửi email không phản hồi sẵn sàng.');
        }
        heritageSmtpCommand($socket, 'EHLO heritage.local', [250], 'Máy chủ SMTP từ chối chào kết nối');
        if ($tls === 'starttls') {
            heritageSmtpCommand($socket, 'STARTTLS', [220], 'Máy chủ SMTP không hỗ trợ STARTTLS');
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new HeritageMailException('Không thể thiết lập kết nối bảo mật TLS tới máy chủ gửi email.');
            }
            heritageSmtpCommand($socket, 'EHLO heritage.local', [250], 'Máy chủ SMTP từ chối chào kết nối sau TLS');
        }
        if ($username !== '') {
            $password = (string)(getenv('SMTP_PASSWORD') ?: '');
            heritageSmtpCommand($socket, 'AUTH LOGIN', [334], 'Xác thực máy chủ gửi email thất bại');
            heritageSmtpCommand($socket, base64_encode($username), [334], 'Xác thực máy chủ gửi email thất bại');
            heritageSmtpCommand($socket, base64_encode($password), [235], 'Xác thực máy chủ gửi email thất bại');
        }

        heritageSmtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250], 'Máy chủ SMTP từ chối địa chỉ người gửi');
        heritageSmtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251], 'Máy chủ SMTP từ chối địa chỉ người nhận');
        heritageSmtpCommand($socket, 'DATA', [354], 'Máy chủ SMTP không cho phép truyền nội dung thư');

        $fromName = trim(preg_replace('/[\r\n\0]+/', ' ', (string)(getenv('SMTP_FROM_NAME') ?: 'Di San So')));
        $cleanSubject = trim(preg_replace('/[\r\n\0]+/', ' ', $subject));
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($cleanSubject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Date: ' . gmdate('D, d M Y H:i:s +0000'),
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($normalizedBody), 76, "\r\n") . '.';
        heritageSmtpCommand($socket, $payload, [250], 'Máy chủ SMTP không chấp nhận nội dung thư');

        try {
            heritageSmtpCommand($socket, 'QUIT', [221], 'Đóng kết nối SMTP');
        } catch (Throwable $ignore) {
            // Email đã được máy chủ SMTP tiếp nhận (250 OK) trước QUIT.
        }
    } finally {
        fclose($socket);
    }
}
