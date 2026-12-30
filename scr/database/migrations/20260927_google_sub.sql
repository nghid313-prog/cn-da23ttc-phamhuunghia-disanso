-- Chạy một lần trên CSDL hiện có; giữ nguyên mọi tài khoản và mật khẩu.
ALTER TABLE `nguoi_dung`
  ADD COLUMN `google_sub` VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
    COMMENT 'Định danh sub của Google; NULL khi chưa liên kết' AFTER `mat_khau_hash`,
  ADD UNIQUE KEY `uk_nguoi_dung_google_sub` (`google_sub`);
