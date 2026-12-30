<?php
require_once __DIR__ . '/mail.php';

const CONTRIBUTION_MAIL_STALE_SECONDS = 120;

function contributionFeedbackNote(array $body): ?string {
    if (!array_key_exists('ghi_chu', $body) || $body['ghi_chu'] === null) {
        return null;
    }
    if (!is_string($body['ghi_chu'])) {
        jsonError('Ghi chú phản hồi không hợp lệ.', 422);
    }
    $note = trim($body['ghi_chu']);
    if ($note === '') {
        return null;
    }
    if (mb_strlen($note, 'UTF-8') > 1000) {
        jsonError('Ghi chú phản hồi không được vượt quá 1000 ký tự.', 422);
    }
    return $note;
}

function contributionFormatDisplayTime(?string $timestamp): string {
    if (!$timestamp) {
        return 'Không rõ thời gian';
    }
    try {
        $dt = new DateTimeImmutable($timestamp, new DateTimeZone('Asia/Ho_Chi_Minh'));
        return $dt->format('d/m/Y H:i') . ' (UTC+7)';
    } catch (Throwable $e) {
        return $timestamp;
    }
}

function contributionBuildFeedbackEmail(array $notification): array {
    $recipientName = trim((string)($notification['ho_ten_nguoi_gui'] ?? ''));
    $greeting = $recipientName !== '' ? ('Xin chào ' . $recipientName . ',') : 'Xin chào bạn,';
    $title = (string)($notification['tieu_de_dong_gop'] ?? '');
    $submittedAt = contributionFormatDisplayTime($notification['thoi_gian_gui_dong_gop'] ?? null);
    $note = trim((string)($notification['ghi_chu_phan_hoi'] ?? ''));
    $result = (string)($notification['loai_ket_qua'] ?? '');

    if ($result === 'da_duyet') {
        $subject = '[Di Sản Số] Đóng góp của bạn đã được duyệt';
        $lines = [
            $greeting,
            '',
            'Cảm ơn bạn đã gửi đóng góp cho dự án Di Sản Số.',
            'Đóng góp của bạn đã được quản trị viên duyệt tiếp nhận:',
            '- Tiêu đề: ' . $title,
            '- Thời điểm gửi: ' . $submittedAt,
            '- Kết quả xử lý: Đã duyệt tiếp nhận',
            '',
            'Lưu ý: Việc duyệt đóng góp ghi nhận kết quả tiếp nhận để ban quản trị xem xét, biên tập; nội dung đóng góp không tự động công bố trực tiếp lên kho tư liệu công khai.',
        ];
    } else {
        $subject = '[Di Sản Số] Thông báo xóa đóng góp của bạn';
        $lines = [
            $greeting,
            '',
            'Ban quản trị Di Sản Số xin thông báo kết quả xử lý đối với đóng góp của bạn:',
            '- Tiêu đề: ' . $title,
            '- Thời điểm gửi: ' . $submittedAt,
            '- Kết quả xử lý: Đã xóa khỏi hệ thống (bao gồm nội dung và hình ảnh đính kèm nếu có)',
        ];
    }

    if ($note !== '') {
        $lines[] = '';
        $lines[] = 'Ghi chú từ quản trị viên:';
        $lines[] = $note;
    }

    $lines[] = '';
    $lines[] = 'Trân trọng,';
    $lines[] = 'Ban quản trị Di Sản Số';

    return [
        'subject' => $subject,
        'body' => implode("\n", $lines) . "\n",
    ];
}

function contributionRecoverStaleNotifications(PDO $pdo): int {
    $stmt = $pdo->prepare(
        "UPDATE dong_gop_thong_bao
         SET trang_thai_gui = 'failed',
             loi_cuoi = COALESCE(NULLIF(loi_cuoi, ''), 'Quá trình gửi email trước đó bị gián đoạn; bạn có thể gửi lại.')
         WHERE trang_thai_gui = 'sending'
           AND TIMESTAMPDIFF(SECOND, COALESCE(lan_thu_cuoi, created_at), NOW()) >= ?"
    );
    $stmt->execute([CONTRIBUTION_MAIL_STALE_SECONDS]);
    return $stmt->rowCount();
}

function contributionFormatNotificationRow(array $row): array {
    $status = (string)$row['trang_thai_gui'];
    $sendingAge = isset($row['sending_age_seconds']) ? (int)$row['sending_age_seconds'] : 0;
    $interrupted = ($status === 'sending' && $sendingAge >= CONTRIBUTION_MAIL_STALE_SECONDS);
    return [
        'id' => (int)$row['id'],
        'dong_gop_id' => $row['dong_gop_id'] !== null ? (int)$row['dong_gop_id'] : null,
        'dong_gop_id_goc' => (int)$row['dong_gop_id_goc'],
        'da_xoa_dong_gop' => $row['dong_gop_id'] === null,
        'nguoi_dung_id' => $row['nguoi_dung_id'] !== null ? (int)$row['nguoi_dung_id'] : null,
        'admin_id' => $row['admin_id'] !== null ? (int)$row['admin_id'] : null,
        'admin_ho_ten' => $row['admin_ho_ten'] ?? null,
        'email_nhan' => (string)$row['email_nhan'],
        'ho_ten_nguoi_gui' => $row['ho_ten_nguoi_gui'],
        'tieu_de_dong_gop' => (string)$row['tieu_de_dong_gop'],
        'thoi_gian_gui_dong_gop' => $row['thoi_gian_gui_dong_gop'],
        'loai_ket_qua' => (string)$row['loai_ket_qua'],
        'ghi_chu_phan_hoi' => $row['ghi_chu_phan_hoi'],
        'trang_thai_gui' => $status,
        'bi_gian_doan' => $interrupted,
        'co_the_gui_lai' => in_array($status, ['pending', 'failed'], true) || $interrupted,
        'so_lan_thu' => (int)$row['so_lan_thu'],
        'lan_thu_cuoi' => $row['lan_thu_cuoi'],
        'thoi_gian_gui_thanh_cong' => $row['thoi_gian_gui_thanh_cong'],
        'loi_cuoi' => $row['loi_cuoi'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
    ];
}

function contributionFetchNotificationById(PDO $pdo, int $notificationId): ?array {
    $q = $pdo->prepare(
        "SELECT n.*, u.ho_ten AS admin_ho_ten,
                TIMESTAMPDIFF(SECOND, COALESCE(n.lan_thu_cuoi, n.created_at), NOW()) AS sending_age_seconds
         FROM dong_gop_thong_bao n
         LEFT JOIN nguoi_dung u ON u.id = n.admin_id
         WHERE n.id = ?
         LIMIT 1"
    );
    $q->execute([$notificationId]);
    $row = $q->fetch();
    return $row ? contributionFormatNotificationRow($row) : null;
}

function contributionFetchNotificationsForContribution(PDO $pdo, int $dongGopId): array {
    $q = $pdo->prepare(
        "SELECT n.*, u.ho_ten AS admin_ho_ten,
                TIMESTAMPDIFF(SECOND, COALESCE(n.lan_thu_cuoi, n.created_at), NOW()) AS sending_age_seconds
         FROM dong_gop_thong_bao n
         LEFT JOIN nguoi_dung u ON u.id = n.admin_id
         WHERE n.dong_gop_id_goc = ?
         ORDER BY n.created_at DESC, n.id DESC"
    );
    $q->execute([$dongGopId]);
    return array_map('contributionFormatNotificationRow', $q->fetchAll());
}

function contributionDeliverNotification(PDO $pdo, int $notificationId): array {
    $notification = contributionFetchNotificationById($pdo, $notificationId);
    if (!$notification) {
        return ['sent' => false, 'error' => 'Không tìm thấy bản ghi thông báo.', 'notification' => null];
    }

    try {
        $mail = contributionBuildFeedbackEmail($notification);
        heritageSendPlainTextMail($notification['email_nhan'], $mail['subject'], $mail['body']);
        $pdo->prepare(
            "UPDATE dong_gop_thong_bao
             SET trang_thai_gui = 'sent', thoi_gian_gui_thanh_cong = NOW(), loi_cuoi = NULL
             WHERE id = ?"
        )->execute([$notificationId]);
        return [
            'sent' => true,
            'error' => null,
            'notification' => contributionFetchNotificationById($pdo, $notificationId),
        ];
    } catch (Throwable $e) {
        $safeError = heritageSafeMailError($e);
        error_log('Contribution notification #' . $notificationId . ' delivery failed: ' . get_class($e));
        try {
            $pdo->prepare(
                "UPDATE dong_gop_thong_bao
                 SET trang_thai_gui = 'failed', loi_cuoi = ?
                 WHERE id = ?"
            )->execute([$safeError, $notificationId]);
        } catch (Throwable $dbErr) {
            error_log('Contribution notification #' . $notificationId . ' status update failed: ' . get_class($dbErr));
        }
        return [
            'sent' => false,
            'error' => $safeError,
            'notification' => contributionFetchNotificationById($pdo, $notificationId),
        ];
    }
}
