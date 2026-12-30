<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/delete_guard.php';
require_once __DIR__ . '/../helpers/contributions.php';
require_once __DIR__ . '/../helpers/contribution_images.php';
require_once __DIR__ . '/../helpers/contribution_notifications.php';

setCorsHeaders();
header('Cache-Control: no-store');

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = (int)($_GET['id'] ?? 0);
$action = (string)($_GET['action'] ?? '');

if ($method === 'GET' && $action === 'form') {
    $user = requireAuth();
    jsonOk(
        contributionForm((int)$user['id']) + [
            'upload' => contributionUploadSettings(),
            'user' => [
                'id' => (int)$user['id'],
                'ho_ten' => (string)($user['ho_ten'] ?? ''),
                'email' => (string)($user['email'] ?? ''),
                'gmail_default' => contributionNormalizeGmail((string)($user['email'] ?? '')),
            ],
        ]
    );
}

if (in_array($method, ['GET', 'HEAD'], true) && $action === 'image') {
    contributionServeImage($pdo, (int)($_GET['image_id'] ?? 0), $method);
}

if ($method === 'POST' && $action === '') {
    $user = requireAuth();
    $userId = (int)$user['id'];
    $multipart = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($multipart) {
        try {
            contributionUploadBudget($pdo, $length);
        } catch (Throwable $e) {
            error_log('Upload budget failed: ' . $e->getMessage());
            jsonError('Chưa thể kiểm tra dung lượng gửi. Vui lòng thử lại.', 503);
        }
        if ($length > contributionUploadSettings()['max_request_bytes']) {
            jsonError('Tổng nội dung gửi quá lớn. Chỉ gửi tối đa 5 ảnh, mỗi ảnh tối đa 2 MB.', 413);
        }
        $body = $_POST;
    } else {
        if ($length > 65536) {
            jsonError('Nội dung gửi quá lớn.', 413);
        }
        $body = json_decode(file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($body)) {
            jsonError('Nội dung gửi phải là một biểu mẫu hợp lệ.', 422);
        }
    }

    $requestKey = contributionGuard($body, $userId);
    if (($body['website'] ?? '') !== '') {
        jsonError('Không thể gửi yêu cầu này. Vui lòng kiểm tra biểu mẫu.', 422);
    }
    $clean = contributionInput($body);
    $images = contributionValidateImages($_FILES);
    $fingerprints = array_map(
        fn($image) => ['name' => $image['name'], 'size' => $image['size'], 'mime' => $image['mime'], 'sha256' => $image['sha256']],
        $images
    );
    $payload = hash('sha256', json_encode(['user_id' => $userId, 'text' => $clean, 'images' => $fingerprints], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $moved = [];

    try {
        $pdo->beginTransaction();
        $bucket = hash('sha256', 'contribution|user|' . $userId);
        $pdo->prepare('INSERT IGNORE INTO dong_gop_limits(bucket_key,window_start,attempts)VALUES(?,NOW(),0)')->execute([$bucket]);
        $lock = $pdo->prepare('SELECT bucket_key FROM dong_gop_limits WHERE bucket_key=? FOR UPDATE');
        $lock->execute([$bucket]);
        $lock->fetch();

        $q = $pdo->prepare('SELECT id,payload_hash FROM dong_gop WHERE request_key=?');
        $q->execute([$requestKey]);
        $existing = $q->fetch();
        if ($existing) {
            $pdo->rollBack();
            if (!hash_equals($existing['payload_hash'], $payload)) {
                jsonError('Đóng góp trước đã được nhận. Hãy mở biểu mẫu mới nếu muốn gửi nội dung hoặc ảnh khác.', 409);
            }
            jsonOk(['message' => 'Đóng góp và ảnh của bạn đã được ghi nhận, đang chờ quản trị xem.', 'duplicate' => true]);
        }

        contributionRateLimit($pdo, $userId);
        $pdo->prepare(
            'INSERT INTO dong_gop(nguoi_dung_id,ho_ten,email,tieu_de,noi_dung,nguon_url,nguon_anh,request_key,payload_hash)
             VALUES(?,?,?,?,?,?,?,?,?)'
        )->execute([
            $userId,
            $clean['ho_ten'],
            $clean['email'],
            $clean['tieu_de'],
            $clean['noi_dung'],
            $clean['nguon_url'],
            $clean['nguon_anh'],
            $requestKey,
            $payload,
        ]);
        $newId = (int)$pdo->lastInsertId();

        if ($images) {
            $dir = dirname(__DIR__, 2) . '/uploads/contributions';
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                throw new RuntimeException('Cannot create private image directory');
            }
            $insert = $pdo->prepare(
                'INSERT INTO dong_gop_anh(dong_gop_id,ten_file_goc,duong_dan,mime,dung_luong_bytes,chieu_rong,chieu_cao,thu_tu)
                 VALUES(?,?,?,?,?,?,?,?)'
            );
            foreach ($images as $index => $image) {
                $path = 'uploads/contributions/' . bin2hex(random_bytes(16)) . '.' . $image['ext'];
                $full = dirname(__DIR__, 2) . '/' . $path;
                if (!move_uploaded_file($image['tmp'], $full)) {
                    throw new RuntimeException('Image move failed');
                }
                $moved[] = $full;
                $insert->execute([$newId, $image['name'], $path, $image['mime'], $image['size'], $image['width'], $image['height'], $index + 1]);
            }
        }
        $pdo->commit();
        jsonOk([
            'id' => $newId,
            'message' => 'Cảm ơn bạn! Đóng góp' . ($images ? ' và ' . count($images) . ' ảnh' : '') . ' đã được ghi nhận và đang chờ quản trị xem. Kết quả xử lý sẽ được gửi tới ' . $clean['email'] . '.',
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($moved as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        error_log('Contribution submit failed: ' . $e->getMessage());
        jsonError('Chưa thể lưu đóng góp hoặc ảnh. Nội dung nhập vẫn được giữ; bạn có thể thử gửi lại.', 500);
    }
}

requireSuperAdmin();

if ($method === 'GET' && $action === 'notifications') {
    contributionRecoverStaleNotifications($pdo);
    $where = ['1=1'];
    $params = [];
    $status = (string)($_GET['trang_thai_gui'] ?? '');
    $resultType = (string)($_GET['loai_ket_qua'] ?? '');
    $keyword = trim((string)($_GET['q'] ?? ''));

    if ($status !== '') {
        if ($status === 'needs_retry') {
            $where[] = "n.trang_thai_gui IN ('pending','failed')";
        } elseif (in_array($status, ['pending', 'sending', 'sent', 'failed'], true)) {
            $where[] = 'n.trang_thai_gui = ?';
            $params[] = $status;
        } else {
            jsonError('Trạng thái gửi email không hợp lệ.', 422);
        }
    }
    if ($resultType !== '') {
        if (!in_array($resultType, ['da_duyet', 'da_xoa'], true)) {
            jsonError('Loại kết quả phản hồi không hợp lệ.', 422);
        }
        $where[] = 'n.loai_ket_qua = ?';
        $params[] = $resultType;
    }
    if ($keyword !== '') {
        $where[] = '(n.tieu_de_dong_gop LIKE ? OR n.email_nhan LIKE ? OR n.ho_ten_nguoi_gui LIKE ? OR CAST(n.dong_gop_id_goc AS CHAR) = ?)';
        array_push($params, "%$keyword%", "%$keyword%", "%$keyword%", $keyword);
    }

    $sqlWhere = implode(' AND ', $where);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $per;

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM dong_gop_thong_bao n WHERE $sqlWhere");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        "SELECT n.*, u.ho_ten AS admin_ho_ten,
                TIMESTAMPDIFF(SECOND, COALESCE(n.lan_thu_cuoi, n.created_at), NOW()) AS sending_age_seconds
         FROM dong_gop_thong_bao n
         LEFT JOIN nguoi_dung u ON u.id = n.admin_id
         WHERE $sqlWhere
         ORDER BY n.created_at DESC, n.id DESC
         LIMIT $per OFFSET $offset"
    );
    $listStmt->execute($params);
    $items = array_map('contributionFormatNotificationRow', $listStmt->fetchAll());
    jsonOk(['data' => $items, 'pagination' => paginate($total, $page, $per)]);
}

if ($method === 'POST' && $action === 'resend-notification') {
    $admin = requireDeletePermission();
    $body = getJsonBody();
    $notificationId = (int)($_GET['notification_id'] ?? ($body['notification_id'] ?? 0));
    if ($notificationId <= 0) {
        jsonError('Mã thông báo không hợp lệ.', 422);
    }

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare(
            "SELECT id, trang_thai_gui,
                    TIMESTAMPDIFF(SECOND, COALESCE(lan_thu_cuoi, created_at), NOW()) AS sending_age_seconds
             FROM dong_gop_thong_bao
             WHERE id = ?
             FOR UPDATE"
        );
        $lock->execute([$notificationId]);
        $row = $lock->fetch();
        if (!$row) {
            $pdo->rollBack();
            jsonError('Không tìm thấy thông báo phản hồi.', 404);
        }
        $status = (string)$row['trang_thai_gui'];
        $age = (int)($row['sending_age_seconds'] ?? 0);
        if ($status === 'sent') {
            $pdo->rollBack();
            jsonError('Thông báo này đã được gửi thành công trước đó.', 409);
        }
        if ($status === 'sending' && $age < CONTRIBUTION_MAIL_STALE_SECONDS) {
            $pdo->rollBack();
            jsonError('Thông báo đang được gửi ở một yêu cầu khác. Vui lòng chờ hoàn tất.', 409);
        }
        $pdo->prepare(
            "UPDATE dong_gop_thong_bao
             SET trang_thai_gui = 'sending',
                 so_lan_thu = so_lan_thu + 1,
                 lan_thu_cuoi = NOW(),
                 loi_cuoi = NULL,
                 admin_id = ?
             WHERE id = ?"
        )->execute([(int)$admin['id'], $notificationId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Contribution resend claim failed: ' . $e->getMessage());
        jsonError('Không thể bắt đầu gửi lại email. Vui lòng thử lại.', 500);
    }

    $delivery = contributionDeliverNotification($pdo, $notificationId);
    jsonOk([
        'message' => $delivery['sent']
            ? 'Đã gửi lại email thông báo thành công.'
            : ('Gửi lại email thất bại: ' . ($delivery['error'] ?: 'Lỗi không xác định.')),
        'email_sent' => $delivery['sent'],
        'email_error' => $delivery['error'],
        'notification' => $delivery['notification'],
    ]);
}

if ($method === 'GET' && $action === '') {
    contributionRecoverStaleNotifications($pdo);
    if ($id > 0) {
        $q = $pdo->prepare(
            "SELECT d.id, d.nguoi_dung_id, d.ho_ten, d.email, d.tieu_de, d.noi_dung,
                    d.nguon_url, d.nguon_anh, d.trang_thai, d.created_at, d.updated_at,
                    u.ho_ten AS tai_khoan_ho_ten, u.email AS tai_khoan_email, u.vai_tro AS tai_khoan_vai_tro
             FROM dong_gop d
             LEFT JOIN nguoi_dung u ON u.id = d.nguoi_dung_id
             WHERE d.id = ?"
        );
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            jsonError('Không tìm thấy đóng góp.', 404);
        }
        $row['images'] = contributionImageMetadata($pdo, $id);
        $notifications = contributionFetchNotificationsForContribution($pdo, $id);
        $row['notifications'] = $notifications;
        $hasApprovedNotification = false;
        foreach ($notifications as $n) {
            if ($n['loai_ket_qua'] === 'da_duyet') {
                $hasApprovedNotification = true;
                break;
            }
        }
        $row['da_tung_duyet'] = ($row['trang_thai'] === 'da_duyet') || $hasApprovedNotification;
        jsonOk(['data' => $row]);
    }

    $where = ['1=1'];
    $params = [];
    $state = (string)($_GET['trang_thai'] ?? '');
    $keyword = trim((string)($_GET['q'] ?? ''));
    if ($state !== '') {
        if (!in_array($state, ['cho_xem', 'da_xem', 'da_duyet', 'da_xu_ly'], true)) {
            jsonError('Trạng thái không hợp lệ.', 422);
        }
        $where[] = 'd.trang_thai = ?';
        $params[] = $state;
    }
    if ($keyword !== '') {
        $where[] = '(d.tieu_de LIKE ? OR d.ho_ten LIKE ? OR d.email LIKE ? OR u.email LIKE ? OR u.ho_ten LIKE ?)';
        array_push($params, "%$keyword%", "%$keyword%", "%$keyword%", "%$keyword%", "%$keyword%");
    }

    $sql = implode(' AND ', $where);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $per;

    $q = $pdo->prepare("SELECT COUNT(*) FROM dong_gop d LEFT JOIN nguoi_dung u ON u.id = d.nguoi_dung_id WHERE $sql");
    $q->execute($params);
    $total = (int)$q->fetchColumn();

    $q = $pdo->prepare(
        "SELECT d.id, d.nguoi_dung_id, d.ho_ten, d.email, d.tieu_de, d.trang_thai, d.created_at,
                u.ho_ten AS tai_khoan_ho_ten, u.email AS tai_khoan_email,
                (SELECT n.trang_thai_gui FROM dong_gop_thong_bao n WHERE n.dong_gop_id_goc = d.id ORDER BY n.id DESC LIMIT 1) AS thong_bao_trang_thai,
                (SELECT n.loai_ket_qua FROM dong_gop_thong_bao n WHERE n.dong_gop_id_goc = d.id ORDER BY n.id DESC LIMIT 1) AS thong_bao_ket_qua
         FROM dong_gop d
         LEFT JOIN nguoi_dung u ON u.id = d.nguoi_dung_id
         WHERE $sql
         ORDER BY d.created_at DESC, d.id DESC
         LIMIT $per OFFSET $offset"
    );
    $q->execute($params);
    jsonOk(['data' => $q->fetchAll(), 'pagination' => paginate($total, $page, $per)]);
}

if ($method === 'PUT' || $method === 'DELETE') {
    $admin = requireDeletePermission();
    if ($id <= 0) {
        jsonError('ID không hợp lệ.', 422);
    }

    if ($method === 'DELETE') {
        $body = getJsonBody();
        $note = contributionFeedbackNote($body);
        $confirmDeleteEmailForApproved = ($body['gui_email_xoa'] ?? null) === true;
        $notificationId = 0;
        $wasApproved = false;
        $emailSkippedReason = null;
        $paths = [];

        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                'SELECT id, nguoi_dung_id, ho_ten, email, tieu_de, trang_thai, created_at
                 FROM dong_gop
                 WHERE id = ?
                 FOR UPDATE'
            );
            $lock->execute([$id]);
            $row = $lock->fetch();
            if (!$row) {
                $pdo->rollBack();
                jsonError('Không tìm thấy đóng góp.', 404);
            }

            $approvedNotifStmt = $pdo->prepare(
                "SELECT 1 FROM dong_gop_thong_bao WHERE dong_gop_id_goc = ? AND loai_ket_qua = 'da_duyet' LIMIT 1"
            );
            $approvedNotifStmt->execute([$id]);
            $wasApproved = ($row['trang_thai'] === 'da_duyet') || (bool)$approvedNotifStmt->fetchColumn();

            $shouldSendEmail = $wasApproved ? $confirmDeleteEmailForApproved : true;
            $recipientEmail = trim((string)($row['email'] ?? ''));
            $hasValidEmail = $recipientEmail !== '' && !preg_match('/[\r\n\0]/', $recipientEmail) && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL);

            if ($shouldSendEmail && $hasValidEmail) {
                $insertNotif = $pdo->prepare(
                    "INSERT INTO dong_gop_thong_bao(
                        dong_gop_id, dong_gop_id_goc, nguoi_dung_id, admin_id,
                        email_nhan, ho_ten_nguoi_gui, tieu_de_dong_gop, thoi_gian_gui_dong_gop,
                        loai_ket_qua, ghi_chu_phan_hoi, trang_thai_gui, so_lan_thu, lan_thu_cuoi
                     ) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, 'da_xoa', ?, 'sending', 1, NOW())"
                );
                $insertNotif->execute([
                    $id,
                    $row['nguoi_dung_id'] !== null ? (int)$row['nguoi_dung_id'] : null,
                    (int)$admin['id'],
                    $recipientEmail,
                    $row['ho_ten'],
                    $row['tieu_de'],
                    $row['created_at'],
                    $note,
                ]);
                $notificationId = (int)$pdo->lastInsertId();
            } elseif ($wasApproved && !$confirmDeleteEmailForApproved) {
                $emailSkippedReason = 'approved_before';
            } else {
                $emailSkippedReason = 'missing_email';
            }

            $files = $pdo->prepare('SELECT duong_dan FROM dong_gop_anh WHERE dong_gop_id = ? FOR UPDATE');
            $files->execute([$id]);
            $paths = $files->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('DELETE FROM dong_gop WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Contribution delete failed: ' . $e->getMessage());
            jsonError('Không thể xóa đóng góp và ảnh.', 500);
        }

        foreach ($paths as $path) {
            try {
                deleteUnusedMedia($pdo, $path);
            } catch (Throwable $e) {
                error_log('Contribution image retained: ' . $e->getMessage());
            }
        }

        if ($notificationId > 0) {
            $delivery = contributionDeliverNotification($pdo, $notificationId);
            jsonOk([
                'message' => $delivery['sent']
                    ? 'Đã xóa đóng góp, xử lý ảnh đính kèm và gửi email thông báo đã xóa cho người gửi.'
                    : 'Đã xóa đóng góp và xử lý ảnh đính kèm, nhưng gửi email thông báo thất bại. Bạn có thể gửi lại trong mục Lịch sử thông báo.',
                'email_sent' => $delivery['sent'],
                'email_skipped' => false,
                'email_error' => $delivery['error'],
                'notification' => $delivery['notification'],
            ]);
        }

        $skipMessage = $emailSkippedReason === 'approved_before'
            ? 'Đã xóa đóng góp và xử lý ảnh đính kèm. Không gửi email “đã xóa” vì đóng góp đã được duyệt trước đó.'
            : 'Đã xóa đóng góp và xử lý ảnh đính kèm. Không gửi email vì bản ghi cũ không có địa chỉ email hợp lệ.';
        jsonOk([
            'message' => $skipMessage,
            'email_sent' => false,
            'email_skipped' => true,
            'email_skipped_reason' => $emailSkippedReason,
        ]);
    }

    // PUT: cập nhật trạng thái (da_xem không gửi email; da_duyet gửi email phản hồi)
    $body = getJsonBody();
    $state = (string)($body['trang_thai'] ?? '');
    if (!in_array($state, ['cho_xem', 'da_xem', 'da_duyet'], true)) {
        jsonError('Trạng thái không hợp lệ.', 422);
    }

    if ($state !== 'da_duyet') {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, trang_thai FROM dong_gop WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch();
            if (!$row) {
                $pdo->rollBack();
                jsonError('Không tìm thấy đóng góp.', 404);
            }
            if ($row['trang_thai'] === 'da_duyet') {
                $pdo->rollBack();
                jsonError('Đóng góp này đã được duyệt, không thể chuyển ngược trạng thái.', 409);
            }
            $pdo->prepare('UPDATE dong_gop SET trang_thai = ? WHERE id = ?')->execute([$state, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Contribution state update failed: ' . $e->getMessage());
            jsonError('Không thể cập nhật trạng thái đóng góp.', 500);
        }
        jsonOk(['message' => 'Đã cập nhật trạng thái đóng góp (không gửi email).', 'email_sent' => false]);
    }

    // Duyệt đóng góp (da_duyet): không tự công bố lên kho tư liệu; gửi 1 email thông báo.
    $note = contributionFeedbackNote($body);
    $notificationId = 0;

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare(
            'SELECT id, nguoi_dung_id, ho_ten, email, tieu_de, trang_thai, created_at
             FROM dong_gop
             WHERE id = ?
             FOR UPDATE'
        );
        $lock->execute([$id]);
        $row = $lock->fetch();
        if (!$row) {
            $pdo->rollBack();
            jsonError('Không tìm thấy đóng góp.', 404);
        }

        $dupCheck = $pdo->prepare(
            "SELECT id FROM dong_gop_thong_bao WHERE dong_gop_id_goc = ? AND loai_ket_qua = 'da_duyet' LIMIT 1 FOR UPDATE"
        );
        $dupCheck->execute([$id]);
        if ($row['trang_thai'] === 'da_duyet' || $dupCheck->fetchColumn()) {
            $pdo->rollBack();
            jsonError('Đóng góp này đã được duyệt trước đó. Nếu email gửi bị lỗi, hãy dùng nút Gửi lại email trong lịch sử thông báo.', 409);
        }

        $pdo->prepare("UPDATE dong_gop SET trang_thai = 'da_duyet' WHERE id = ?")->execute([$id]);

        $recipientEmail = trim((string)($row['email'] ?? ''));
        $hasValidEmail = $recipientEmail !== '' && !preg_match('/[\r\n\0]/', $recipientEmail) && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL);
        if ($hasValidEmail) {
            $insertNotif = $pdo->prepare(
                "INSERT INTO dong_gop_thong_bao(
                    dong_gop_id, dong_gop_id_goc, nguoi_dung_id, admin_id,
                    email_nhan, ho_ten_nguoi_gui, tieu_de_dong_gop, thoi_gian_gui_dong_gop,
                    loai_ket_qua, ghi_chu_phan_hoi, trang_thai_gui, so_lan_thu, lan_thu_cuoi
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'da_duyet', ?, 'sending', 1, NOW())"
            );
            $insertNotif->execute([
                $id,
                $id,
                $row['nguoi_dung_id'] !== null ? (int)$row['nguoi_dung_id'] : null,
                (int)$admin['id'],
                $recipientEmail,
                $row['ho_ten'],
                $row['tieu_de'],
                $row['created_at'],
                $note,
            ]);
            $notificationId = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Contribution approve failed: ' . $e->getMessage());
        jsonError('Không thể duyệt đóng góp.', 500);
    }

    if ($notificationId > 0) {
        $delivery = contributionDeliverNotification($pdo, $notificationId);
        jsonOk([
            'message' => $delivery['sent']
                ? 'Đã duyệt đóng góp và gửi email thông báo cho người gửi.'
                : 'Đã duyệt đóng góp, nhưng gửi email thông báo thất bại. Bạn có thể gửi lại trong mục Lịch sử thông báo.',
            'email_sent' => $delivery['sent'],
            'email_skipped' => false,
            'email_error' => $delivery['error'],
            'notification' => $delivery['notification'],
        ]);
    }

    jsonOk([
        'message' => 'Đã duyệt đóng góp. Không gửi email vì bản ghi cũ không có địa chỉ email hợp lệ.',
        'email_sent' => false,
        'email_skipped' => true,
        'email_skipped_reason' => 'missing_email',
    ]);
}

jsonError('Phương thức không hỗ trợ.', 405);
