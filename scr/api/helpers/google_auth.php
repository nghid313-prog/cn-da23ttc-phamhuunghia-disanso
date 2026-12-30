<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';
require_once __DIR__ . '/response.php';

function googleSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/du_an_van_hoa/',
        'secure' => googleRequestIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function googleRequestIsHttps(): bool {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    // ngrok terminates TLS, then forwards to the local Apache over HTTP.
    // Trust its scheme header only for this configured host and a known upstream.
    // Docker Desktop forwards host traffic from its bridge gateway, which is
    // configured explicitly rather than accepting arbitrary X-Forwarded-Proto.
    $expectedHost = parse_url(GOOGLE_HTTPS_ORIGIN, PHP_URL_HOST);
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $trustedProxy = getenv('HERITAGE_TRUSTED_PROXY_IP') ?: '';
    $trustedUpstream = in_array($remote, ['127.0.0.1', '::1'], true) ||
        ($trustedProxy !== '' && filter_var($trustedProxy, FILTER_VALIDATE_IP) &&
            hash_equals($trustedProxy, $remote));
    return ($_SERVER['HTTP_HOST'] ?? '') === $expectedHost &&
        $trustedUpstream &&
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function googleCsrfToken(): string {
    googleSession();
    if (empty($_SESSION['google_csrf']) || (int)($_SESSION['google_csrf_at'] ?? 0) < time() - 600) {
        $_SESSION['google_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['google_csrf_at'] = time();
    }
    return $_SESSION['google_csrf'];
}

function requireGoogleCsrf(array $body): string {
    $expected = googleCsrfToken();
    $provided = $body['csrf'] ?? null;
    $scheme = googleRequestIsHttps() ? 'https' : 'http';
    $requestOrigin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    $browserOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!is_string($provided) || !hash_equals($expected, $provided) ||
        $browserOrigin !== $requestOrigin ||
        !in_array($requestOrigin, [GOOGLE_LOCAL_ORIGIN, GOOGLE_HTTPS_ORIGIN], true)) {
        jsonError('Yêu cầu Google không hợp lệ hoặc phiên đã hết hạn. Vui lòng tải lại trang.', 403);
    }
    return $expected;
}

function rotateGoogleCsrf(): void {
    googleSession();
    unset($_SESSION['google_csrf'], $_SESSION['google_csrf_at']);
}

function googleBase64Url(string $part): ?string {
    if ($part === '' || !preg_match('/^[A-Za-z0-9_-]+$/D', $part)) return null;
    $padding = str_repeat('=', (4 - strlen($part) % 4) % 4);
    $decoded = base64_decode(strtr($part, '-_', '+/') . $padding, true);
    return $decoded === false ? null : $decoded;
}

function verifyGoogleIdToken(string $token, string $nonce): ?array {
    if (strlen($token) > 8192) return null;
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
    $headerBytes = googleBase64Url($encodedHeader);
    $payloadBytes = googleBase64Url($encodedPayload);
    $signature = googleBase64Url($encodedSignature);
    if ($headerBytes === null || $payloadBytes === null || $signature === null) return null;
    $header = json_decode($headerBytes, true);
    $claims = json_decode($payloadBytes, true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? null) !== 'RS256' ||
        !is_string($header['kid'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $header['kid'])) return null;

    // Fixed Google HTTPS endpoint; TLS verification remains enabled. Fail closed if unavailable.
    $curl = curl_init('https://www.googleapis.com/oauth2/v1/certs');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $certJson = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if (!is_string($certJson) || $httpCode !== 200 || strlen($certJson) > 65536)
        throw new RuntimeException('Không thể lấy khóa xác minh Google.');
    $certs = json_decode($certJson, true);
    $certificate = is_array($certs) ? ($certs[$header['kid']] ?? null) : null;
    if (!is_string($certificate) || !str_contains($certificate, 'BEGIN CERTIFICATE')) return null;
    $validSignature = openssl_verify($encodedHeader . '.' . $encodedPayload,
        $signature, $certificate, OPENSSL_ALGO_SHA256);
    if ($validSignature !== 1) return null;

    $now = time();
    if (($claims['aud'] ?? null) !== GOOGLE_CLIENT_ID ||
        !in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true) ||
        !is_int($claims['exp'] ?? null) || $claims['exp'] <= $now ||
        (isset($claims['iat']) && (!is_int($claims['iat']) || $claims['iat'] > $now + 60)) ||
        (isset($claims['nbf']) && (!is_int($claims['nbf']) || $claims['nbf'] > $now)) ||
        (isset($claims['azp']) && $claims['azp'] !== GOOGLE_CLIENT_ID) ||
        !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce']) ||
        !is_string($claims['sub'] ?? null) ||
        !preg_match('/^[A-Za-z0-9._-]{1,255}$/D', $claims['sub']) ||
        !is_string($claims['email'] ?? null) || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL) ||
        !in_array($claims['email_verified'] ?? null, [true, 'true'], true)) return null;
    return $claims;
}
