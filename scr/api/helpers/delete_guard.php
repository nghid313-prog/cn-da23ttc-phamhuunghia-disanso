<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/google_auth.php';

function deleteCsrfToken(int $userId): string {
    googleSession();
    if (($_SESSION['delete_user'] ?? null) !== $userId || empty($_SESSION['delete_csrf'])) {
        $_SESSION['delete_user'] = $userId;
        $_SESSION['delete_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['delete_csrf'];
}
function requireDeletePermission(): array {
    $user = requireSuperAdmin();
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $origin = (googleRequestIsHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    if (!is_string($provided) || !hash_equals(deleteCsrfToken((int)$user['id']), $provided) ||
        ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
        jsonError('Yêu cầu xóa không hợp lệ hoặc phiên đã hết hạn. Hãy tải lại trang.', 403);
    }
    return $user;
}

/** Only delete generated media inside uploads, and only after DB commit and reference checks. */
function deleteUnusedMedia(PDO $pdo, string $path): void {
    if (!preg_match('~^uploads/(?:audio|image|video|document|model_3d|narration|topics|ethnic|supplementary|contributions)/[a-f0-9]{32}\.[a-z0-9]+$~D', $path)) return;
    // Check all string/JSON values in the actual schema, including main images, local videos,
    // narration, attachment paths and category/user images. Substring matching retains aliases
    // such as absolute URLs or ../uploads paths conservatively rather than deleting shared media.
    $columns = $pdo->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND DATA_TYPE IN ('varchar','char','text','mediumtext','longtext','json')")->fetchAll();
    foreach ($columns as $column) {
        $table = str_replace('`', '``', $column['TABLE_NAME']);
        $field = str_replace('`', '``', $column['COLUMN_NAME']);
        $check = $pdo->prepare("SELECT 1 FROM `$table` WHERE LOCATE(?, CAST(`$field` AS CHAR)) > 0 LIMIT 1");
        $check->execute([$path]);
        if ($check->fetchColumn()) return;
    }
    $root = realpath(dirname(__DIR__, 2) . '/uploads');
    $file = realpath(dirname(__DIR__, 2) . '/' . $path);
    if (!$root || !$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return;
    if (is_file($file) && !unlink($file)) error_log('Unused media cleanup failed: ' . $path);
}

function deleteCategory(PDO $pdo, string $table, int $id, string $label): void {
    requireDeletePermission();
    if (!in_array($table, ['dan_toc','chu_de'], true) || $id <= 0) jsonError('ID không hợp lệ.', 422);
    try {
        $pdo->beginTransaction();
        $row = $pdo->prepare("SELECT * FROM `$table` WHERE id=? FOR UPDATE");
        $row->execute([$id]); $item = $row->fetch();
        if (!$item) { $pdo->rollBack(); jsonError('Không tìm thấy ' . $label . '.', 404); }
        $refs = $pdo->prepare("SELECT COUNT(*) FROM tu_lieu WHERE `{$table}_id`=?");
        $refs->execute([$id]);
        if ((int)$refs->fetchColumn() > 0) {
            $pdo->rollBack();
            jsonError('Không thể xóa ' . $label . ' đang có tư liệu tham chiếu, kể cả bản nháp. Cần chuyển hoặc xóa tư liệu trước.', 409);
        }
        $pdo->prepare("DELETE FROM `$table` WHERE id=?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Category deletion failed: ' . $e->getMessage());
        jsonError('Không thể xóa ' . $label . '. Cần chuyển hoặc xóa tư liệu tham chiếu trước.', 409);
    }
    // Keep category images in uploads; they can be reused elsewhere.
    jsonOk(['message'=>'Đã xóa ' . $label . '.']);
}
