# Di Sản Số — Kho Lưu Trữ Tư Liệu Văn Hóa

Bản mã nguồn công khai (đã loại bỏ `.env`, mật khẩu, token, bản sao lưu riêng tư, dữ liệu tài khoản thật và ảnh đóng góp riêng tư).

## Yêu cầu môi trường

- [Docker](https://www.docker.com/) & Docker Compose (khuyến nghị)
- Hoặc môi trường PHP 8.2+ (có `pdo_mysql`, `curl`, `fileinfo`, `mbstring`, `openssl`, `ffmpeg` nếu dùng TTS tiếng Việt), Apache (`mod_rewrite`, `mod_headers`) và MySQL 8.x / MariaDB.

## Khởi chạy nhanh bằng Docker

1. Sao chép file cấu hình mẫu và điền giá trị riêng của bạn:

   ```bash
   cp .env.example .env
   ```

   Điền tối thiểu `MYSQL_ROOT_PASSWORD` và `HERITAGE_DB_PASSWORD` trong `.env`. Các khóa tích hợp bên ngoài (`GOOGLE_CLIENT_ID`, `VIETTEL_TTS_TOKEN`, `SMTP_*`) là tùy chọn:
   - Email cục bộ mặc định dùng **Mailpit** (`http://127.0.0.1:8025`).
   - Nếu không đặt `VIETTEL_TTS_TOKEN`, các trang web vẫn chạy bình thường (chỉ chức năng tạo giọng đọc tiếng Việt trên trang QR báo chưa cấu hình token).
   - Nếu không đặt `GOOGLE_CLIENT_ID`, người dùng vẫn đăng ký/đăng nhập bằng email và mật khẩu.

2. Khởi động các dịch vụ:

   ```bash
   docker compose up -d --build
   ```

   - Website: `http://localhost:8082/du_an_van_hoa/`
   - phpMyAdmin: `http://127.0.0.1:8083/`
   - Mailpit: `http://127.0.0.1:8025/`

3. Nạp cấu trúc CSDL và dữ liệu danh mục mẫu:

   ```bash
   docker compose exec -T db mysql -u root -p"$MYSQL_ROOT_PASSWORD" < database/schema.sql
   ```

   *(Trên Windows PowerShell, có thể dùng `Get-Content database\schema.sql -Raw | docker compose exec -T db mysql -u root -p<mat_khau_root>` hoặc nhập qua phpMyAdmin.)*

4. Chạy các file migration bổ sung (theo đúng thứ tự):

   ```bash
   docker compose exec -T db mysql -u root -p"$MYSQL_ROOT_PASSWORD" heritage_archive_db < database/migrations/20261010_avatar_review.sql
   docker compose exec -T db mysql -u root -p"$MYSQL_ROOT_PASSWORD" heritage_archive_db < database/migrations/20261023_password_reset.sql
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261126_linked_videos.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261127_deleted_qr.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261129_supplementary_images.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261201_admin_qr_contributions.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261201_contribution_images.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261218_qr_bilingual.php
   docker compose exec -T web php /var/www/html/du_an_van_hoa/database/migrations/20261229_contribution_feedback.php
   ```

   *(Các cột `google_sub`, `gioi_thieu_en`, `ten_tu_lieu_en`, `qr_metadata_en`, `thuyet_minh_vi`, `thuyet_minh_en` đã có sẵn trong `database/schema.sql`; nếu nâng cấp từ CSDL cũ hơn, chạy thêm `20260927_google_sub.sql` và `20261009_narration.php`.)*

5. Kích hoạt hoặc tạo mật khẩu cho tài khoản quản trị:

   Các tài khoản trong `database/schema.sql` là tài khoản mẫu đã **vô hiệu hóa mật khẩu** (`!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!`). Để đăng nhập quản trị trên máy cục bộ, hãy đặt lại mật khẩu và email của tài khoản admin mẫu bằng `password_hash()` trong PHP:

   ```bash
   docker compose exec -T web php -r '
   require "/var/www/html/du_an_van_hoa/api/config/database.php";
   $hash = password_hash("DoiMatKhauManhNgay!", PASSWORD_BCRYPT, ["cost" => 12]);
   getDB()->prepare("UPDATE nguoi_dung SET email = ?, mat_khau_hash = ?, trang_thai = ? WHERE id = 1")
     ->execute(["admin@example.com", $hash, "active"]);
   echo "Updated admin account.\n";
   '
   ```

## Tích hợp tùy chọn

- **Google Identity Services**: Tạo OAuth 2.0 Web Client ID trên Google Cloud Console, thêm Authorized JavaScript Origin (vd. `http://localhost:8082`) và đặt `GOOGLE_CLIENT_ID` trong `.env`.
- **Viettel AI TTS**: Đặt `VIETTEL_TTS_TOKEN` và `VIETTEL_TTS_VOICE` trong `.env`. Xem `docker/VIETTEL_TTS.md`.
- **Gmail SMTP / SMTP thực**: Đặt `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD` (App Password), `SMTP_FROM_EMAIL`, `SMTP_TLS=starttls` trong `.env`.
- **Thông tin liên hệ footer**: Cập nhật email/điện thoại mẫu trong `includes/public-footer.php`, `gioi-thieu.php` và `dang-nhap.php`.

## Cấu trúc chính

- `admin/` — Giao diện quản trị tư liệu, dân tộc, chủ đề, người dùng, mã QR và đóng góp
- `api/` — REST API & helper PHP (`auth`, `tu-lieu`, `dan-toc`, `chu-de`, `dong-gop`, `qr`, `avatar`, `anh-phu`, `thong-ke`)
- `assets/` — Biểu trưng SVG, phông chữ icon và metadata nguồn tư liệu
- `css/`, `js/` — Giao diện và logic phía trình duyệt (gồm `js/vendor/qrcode.js`)
- `database/` — `schema.sql` (đã làm sạch), `migrations/`, `seeds/` (được bảo vệ bởi `.htaccess`)
- `docker/` — Cấu hình Apache, PHP và tài liệu Viettel TTS
- `docs/` — Tài liệu thiết kế và hướng dẫn các phân hệ
- `includes/` — Thành phần giao diện dùng chung
- `tests/` — Script kiểm thử tích hợp cục bộ (dùng dữ liệu giả lập)
- `uploads/` — Chỉ giữ cấu trúc thư mục và quy tắc `.htaccess` bảo mật (không kèm tệp tải lên riêng tư)

## Lưu ý bảo mật

- Không bao giờ commit file `.env`, bản sao lưu SQL thật hoặc tệp trong `uploads/`.
- Thư mục `uploads/contributions/`, `uploads/supplementary/`, `uploads/narration/`, `uploads/video/` và `database/` đã được cấu hình `Require all denied` qua Apache `.htaccess`.
