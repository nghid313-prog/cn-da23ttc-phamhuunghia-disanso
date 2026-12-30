<?php
/** Password reset for the existing nguoi_dung password and single API session. */

function passwordResetSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/du_an_van_hoa/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function passwordResetCsrfToken(): string {
    passwordResetSession();
    if (empty($_SESSION['password_reset_csrf'])) {
        $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['password_reset_csrf'];
}

function requirePasswordResetCsrf(): void {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(passwordResetCsrfToken(), $sent)) {
        jsonError('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.', 403);
    }
}

function passwordResetBaseUrl(): string {
    // Never derive reset links from Host or forwarded headers.
    $url = rtrim((string)(getenv('HERITAGE_SITE_URL') ?: ''), '/');
    $parts = parse_url($url);
    if (!$parts || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        throw new RuntimeException('HERITAGE_SITE_URL is invalid');
    }
    return $url;
}

function handleForgotPassword(PDO $pdo, array $body): void {
    requirePasswordResetCsrf();
    $email = $body['email'] ?? null;
    if (!is_string($email) || strlen($email) > 150 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        jsonError('Vui lòng nhập địa chỉ email hợp lệ.', 422);
    }
    $email = strtolower(trim($email));
    $generic = ['message' => 'Nếu email có tài khoản dùng mật khẩu, chúng tôi sẽ gửi liên kết đặt lại. Hãy kiểm tra hộp thư.'];
    $key = (string)(getenv('HERITAGE_DB_PASSWORD') ?: 'password-reset');
    $emailHash = hash_hmac('sha256', $email, $key);
    $ipHash = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''), $key);

    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM password_reset_requests WHERE created_at < NOW() - INTERVAL 2 DAY');
        $limit = $pdo->prepare('SELECT
            (SELECT COUNT(*) FROM password_reset_requests WHERE email_hash = ? AND created_at > NOW() - INTERVAL 1 HOUR) AS email_count,
            (SELECT COUNT(*) FROM password_reset_requests WHERE ip_hash = ? AND created_at > NOW() - INTERVAL 1 HOUR) AS ip_count');
        $limit->execute([$emailHash, $ipHash]);
        $counts = $limit->fetch();
        if ((int)$counts['email_count'] >= 3 || (int)$counts['ip_count'] >= 10) {
            $pdo->commit();
            jsonOk($generic);
        }
        $pdo->prepare('INSERT INTO password_reset_requests (email_hash, ip_hash) VALUES (?, ?)')
            ->execute([$emailHash, $ipHash]);
        $userStmt = $pdo->prepare('SELECT id, password_login_enabled FROM nguoi_dung WHERE email = ? LIMIT 1');
        $userStmt->execute([$email]);
        $user = $userStmt->fetch();
        if (!$user || !(int)$user['password_login_enabled']) {
            $pdo->commit();
            jsonOk($generic);
        }
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([$user['id']]);
        $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
            VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)')
            ->execute([$user['id'], hash('sha256', $token)]);
        $tokenId = (int)$pdo->lastInsertId();
        $pdo->commit();
        $link = passwordResetBaseUrl() . '/quen-mat-khau.php?token=' . rawurlencode($token);
        try {
            sendPasswordResetMail($email, $link);
        } catch (Throwable $e) {
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE id = ?')->execute([$tokenId]);
            error_log('Password reset email delivery failed: ' . get_class($e));
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Password reset request failed: ' . get_class($e));
    }
    jsonOk($generic);
}

function handleResetPassword(PDO $pdo, array $body): void {
    requirePasswordResetCsrf();
    $token = $body['token'] ?? null;
    $password = $body['mat_khau_moi'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        jsonError('Liên kết đặt lại không hợp lệ hoặc đã hết hạn.', 400);
    }
    if (!is_string($password) || strlen($password) < 8) {
        jsonError('Mật khẩu mới phải có ít nhất 8 ký tự.', 422);
    }
    if (strlen($password) > 4096) jsonError('Mật khẩu quá dài.', 422);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT t.id, t.user_id, (t.expires_at <= NOW()) AS expired, t.used_at, u.password_login_enabled
            FROM password_reset_tokens t JOIN nguoi_dung u ON u.id = t.user_id
            WHERE t.token_hash = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        if (!$row || $row['used_at'] !== null || (int)$row['expired'] === 1
            || !(int)$row['password_login_enabled']) {
            $pdo->rollBack();
            jsonError('Liên kết đặt lại không hợp lệ hoặc đã hết hạn.', 400);
        }
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $pdo->prepare('UPDATE nguoi_dung SET mat_khau_hash = ?, api_token = NULL, token_het_han = NULL WHERE id = ?')
            ->execute([$hash, $row['user_id']]);
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
            ->execute([$row['user_id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    setcookie('heritage_session', '', [
        'expires' => time() - 3600, 'path' => '/du_an_van_hoa/',
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    jsonOk(['message' => 'Đã đặt lại mật khẩu. Vui lòng đăng nhập bằng mật khẩu mới.']);
}

function smtpRead($socket): int {
    $line = '';
    do {
        $line = fgets($socket, 2048);
        if ($line === false) throw new RuntimeException('SMTP connection closed');
    } while (strlen($line) > 3 && $line[3] === '-');
    return (int)substr($line, 0, 3);
}

function smtpCommand($socket, string $command, array $accepted): void {
    if (fwrite($socket, $command . "\r\n") === false || !in_array(smtpRead($socket), $accepted, true)) {
        throw new RuntimeException('SMTP command failed');
    }
}

function sendPasswordResetMail(string $to, string $link): void {
    $host = (string)(getenv('SMTP_HOST') ?: '');
    $port = (int)(getenv('SMTP_PORT') ?: 0);
    $from = (string)(getenv('SMTP_FROM_EMAIL') ?: '');
    $tls = strtolower((string)(getenv('SMTP_TLS') ?: 'none'));
    if ($host === '' || $port < 1 || $port > 65535 || !filter_var($from, FILTER_VALIDATE_EMAIL)
        || !in_array($tls, ['none', 'starttls', 'ssl'], true)) {
        throw new RuntimeException('SMTP configuration incomplete');
    }
    $socket = @stream_socket_client(($tls === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
        $errno, $error, 10, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('SMTP connection failed');
    stream_set_timeout($socket, 10);
    try {
        if (smtpRead($socket) !== 220) throw new RuntimeException('SMTP greeting failed');
        smtpCommand($socket, 'EHLO heritage.local', [250]);
        if ($tls === 'starttls') {
            smtpCommand($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP TLS negotiation failed');
            }
            smtpCommand($socket, 'EHLO heritage.local', [250]);
        }
        $username = (string)(getenv('SMTP_USERNAME') ?: '');
        if ($username !== '') {
            if ($tls === 'none') throw new RuntimeException('SMTP authentication requires TLS');
            smtpCommand($socket, 'AUTH LOGIN', [334]);
            smtpCommand($socket, base64_encode($username), [334]);
            smtpCommand($socket, base64_encode((string)(getenv('SMTP_PASSWORD') ?: '')), [235]);
        }
        smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250]);
        smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtpCommand($socket, 'DATA', [354]);
        $fromName = (string)(getenv('SMTP_FROM_NAME') ?: 'Di San So');
        $subject = 'Đặt lại mật khẩu Di Sản Số';
        $body = "Bạn đã yêu cầu đặt lại mật khẩu. Mở liên kết sau trong 30 phút:\n\n" . $link
            . "\n\nNếu bạn không yêu cầu, hãy bỏ qua email này.\n";
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Date: ' . gmdate('D, d M Y H:i:s +0000'),
        ];
        smtpCommand($socket, implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n") . '.', [250]);
        smtpCommand($socket, 'QUIT', [221]);
    } finally {
        fclose($socket);
    }
}
