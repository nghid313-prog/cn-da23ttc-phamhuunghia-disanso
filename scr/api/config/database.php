<?php
/**
 * Kết nối CSDL heritage_archive_db bằng PDO
 * Dùng chung cho toàn bộ API
 */

define('DB_HOST', getenv('HERITAGE_DB_HOST') ?: '127.0.0.1');
// XAMPP on this machine listens on 3308; Docker sets HERITAGE_DB_PORT=3306.
define('DB_PORT', (int)(getenv('HERITAGE_DB_PORT') ?: '3308'));
define('DB_NAME', getenv('HERITAGE_DB_NAME') ?: 'heritage_archive_db');
define('DB_USER', getenv('HERITAGE_DB_USER') ?: 'root');
define('DB_PASS', getenv('HERITAGE_DB_PASSWORD') !== false ? getenv('HERITAGE_DB_PASSWORD') : '');
define('DB_CHARSET', 'utf8mb4');

define('TOKEN_EXPIRE_HOURS', 24);
// Đổi HERITAGE_SITE_URL khi triển khai trên tên miền khác; QR chỉ lưu token/đường dẫn tương đối.
define('SITE_BASE_URL', getenv('HERITAGE_SITE_URL') ?: 'http://localhost:8082/du_an_van_hoa');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone='+07:00'",
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Không thể kết nối cơ sở dữ liệu.',
                'code'    => 503,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    return $pdo;
}
