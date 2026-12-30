# QR Việt / English — 18/12/2026

Web cục bộ: http://localhost:8082/du_an_van_hoa/ . Mở lại bất kỳ QR đang công khai để chọn **Tiếng Việt** hoặc **English** phía trên ảnh tư liệu.

## Cách sử dụng

- Lần đầu mặc định tiếng Việt. Lựa chọn được lưu trong `localStorage` với khóa `heritage.qr.language` trên cùng trình duyệt và tên miền. Nếu trình duyệt chặn lưu trữ, vẫn đổi ngôn ngữ được trong lần xem hiện tại.
- Đổi ngôn ngữ ngay trên trang, không điều hướng, không đổi URL/token và không gọi API ghi lượt quét. Mở hoặc tải lại URL vẫn được tính một lần xem QR theo cơ chế cũ.
- Ảnh, video MP4 công khai và liên kết video dùng chung DOM giữa hai ngôn ngữ. Đổi ngôn ngữ dừng giọng đọc cũ và tạm dừng video đang phát.
- Quản trị → Tư liệu → Sửa → **English · Nội dung trang QR**: sửa tiêu đề, giới thiệu/nội dung và thông tin bổ sung rồi bấm **Lưu hồ sơ**. Mở/tải lại QR để đọc bản vừa lưu.
- Cần đủ tiêu đề và nội dung tiếng Anh. Nếu thiếu một trong hai, English hiện đúng câu “English translation is not available yet.” và nút quay về tiếng Việt. Không tự lấy nội dung Việt làm bản English.
- Thông tin bổ sung tiếng Anh là tùy chọn; trường chưa dịch sẽ không hiện trong English. Tên dân tộc được giữ như tên riêng. Chú thích bản quyền ảnh gốc giữ `lang="vi"`. Liên kết hồ sơ chi tiết ghi rõ **Vietnamese**, vì phạm vi song ngữ là trang QR.

## Dữ liệu và sao lưu

Sao lưu nằm trong `_private_backups/qr-bilingual-20261218/`, bị loại khỏi Docker build:

- `source-before.zip`: mã nguồn trước sửa, gồm tài nguyên trong source.
- `database-before.sql`: toàn bộ DB trước migration và nạp bản dịch.
- `tts-cache-before.tar`: cache TTS trước đổi mã nguồn phục vụ audio.
- `uploads-unchanged.zip`: 58 tệp upload được giữ nguyên trong tác vụ; không sửa/xóa media.
- `baseline.json`: danh tính, token, URL và số lượt quét QR trước rebuild.

Tận dụng `tu_lieu.gioi_thieu_en` đã có. Migration chỉ thêm `ten_tu_lieu_en` và `qr_metadata_en` (JSON cho tên bản địa, chủ đề, tác giả, thời gian, địa điểm). Migration và seed chạy bằng CLI, không mở chức năng ghi dữ liệu qua HTTP.

`database/.htaccess` chặn toàn bộ thư mục DB qua HTTP, gồm JSON seed. Nhờ vậy bản seed không trở thành đường xem tắt bản tiếng Anh khi một tư liệu sau này chuyển về nháp hoặc hạn chế truy cập.

Đã chuẩn bị đủ 7 tư liệu `da_xuat_ban` + `open_access`: ID **15, 18, 19, 20, 21, 22, 23**. Giữ nguyên bản tiếng Anh hiện có của ID 15; bổ sung 6 bản nội dung còn thiếu, 7 tiêu đề và metadata tương ứng. Bản dịch dựa trên nguyên văn Việt tại thời điểm sao lưu, giữ tên lễ hội, địa danh, các mốc thời gian, giới hạn diễn giải và đường dẫn nguồn. Không tự dịch khi khách quét QR.

`database/seeds/qr-english-20261218.json` chứa bản dịch và SHA-256 của tiêu đề + nội dung Việt làm nguồn. Seed chỉ điền trường còn trống, kiểm tra lại trạng thái công khai và hash nguồn trước khi lưu. Đã chạy hai lần: lần đầu cập nhật 7 bài, lần sau cập nhật 0 bài. Không đổi trạng thái nháp hay quyền FPIC.

Để áp dụng trên bản triển khai khác sau khi sao lưu và chép source:

```sh
php database/migrations/20261218_qr_bilingual.php
php database/seed_qr_english.php
```

Không tự phục hồi toàn bộ DB cũ trên hệ thống đang có dữ liệu mới. Khi cần quay lui, lấy source và các giá trị liên quan từ bản sao lưu, đối chiếu trước khi phục hồi.

## Giọng đọc

Tiếng Việt tiếp tục dùng Viettel AI với giọng cấu hình phía PHP. Đã đọc trực tiếp `https://viettelai.vn/tts/voices`: 16 giọng vùng Bắc/Trung/Nam, không có giọng English. [Tài liệu Viettel AI](https://viettelai.vn/en/tai-lieu) cũng mô tả TTS tiếng Việt. Không đoán mã giọng English và không gửi văn bản English vào giọng Việt.

English dùng Web Speech API, chỉ chọn đối tượng giọng thật từ `speechSynthesis.getVoices()` có `lang` bắt đầu bằng `en`; ưu tiên giọng cục bộ. Nếu chưa có hoặc thiết bị không hỗ trợ, hiện thông báo âm thanh chưa khả dụng và vô hiệu hóa nút nghe, văn bản vẫn đọc được. Lắng nghe `voiceschanged` để nhận các giọng nạp trễ.

Lần bắt đầu với một giọng, phát thử “Hello. Welcome to Di Sản Số.”. Chỉ sau khi câu mẫu kết thúc thành công mới đọc nội dung. Nội dung dài chia đoạn ngắn; đọc lại dùng đúng nội dung đang chọn. Đổi ngôn ngữ hủy speech cũ, dừng MP3 cũ và bỏ qua callback cũ. Không tạo cache audio English trên máy chủ và không gọi Viettel cho English.

Cache MP3 mới của tiếng Việt tách theo provider/phiên bản, `vi`, giọng, tốc độ, ID tư liệu và hash nội dung đã xử lý phát âm. Cache tiếng Việt cũ đúng hash vẫn dùng lại để không tốn hạn mức. Endpoint kiểm tra quyền xuất bản, FPIC và QR thu hồi trước khi đọc cache. Đã bổ sung chặn QR thu hồi ở endpoint audio. Token Viettel vẫn chỉ được đọc phía máy chủ; không thêm khóa vào JS/HTML.

Không đăng ký/mua dịch vụ, không tạo audio dài bằng dịch vụ tính phí. Kiểm tra tiếng Việt dùng cache có sẵn, header báo `HIT`, `X-Narration-Calls: 0`.

## Triển khai và kiểm thử

Đã dùng `docker compose up -d --build --no-deps web`. Chỉ `heritage-web` được tạo lại; DB, Mailpit và phpMyAdmin không khởi động lại.

Kiểm tra cú pháp các PHP/JS thay đổi đã qua. Bộ kiểm thử tích hợp: `node tests/qr-bilingual.cjs`; kết quả JSON và ảnh chụp nằm trong `_private_backups/qr-bilingual-20261218/qa/`. Bộ kiểm thử tạo tài khoản/tư liệu QA tạm để sửa dữ liệu, rồi xóa chúng trong `finally`.

Kết quả lần chạy cuối: **14 nhóm kiểm tra đều đạt**, không có lỗi JavaScript. Bao gồm mặc định/ghi nhớ ngôn ngữ; sáu lần chuyển không thay đổi URL, số lượt quét hay nhật ký; giữ cùng ảnh/video; thiếu bản dịch và quay lại Việt; chặn nháp/FPIC/QR thu hồi; chặn English ở endpoint Viettel; QR cũ; lưu bản dịch bằng form thật; đọc lại/dừng/hủy callback; đọc đủ các đoạn bài dài; thiết bị giả lập thiếu giọng English; đủ 7 bản dịch công khai. Kiểm tra voice thiếu và callback/chia đoạn sử dụng bộ giả lập được ghi riêng trong báo cáo, không tính là giọng thật trên điện thoại.

Các lần mở/tải lại QR trong kiểm thử vẫn ghi lượt quét theo cơ chế cũ; riêng thao tác chuyển ngôn ngữ không ghi thêm lượt.

Giọng thật được Chrome trên Windows trả về: **Microsoft David — English (United States), en-US**. Đã nhận sự kiện bắt đầu/kết thúc thành công cho câu mẫu và nội dung English kiểm thử; đã đọc lại và dừng khi chuyển ngôn ngữ. Tiếng Việt của QR cũ ID 15 đã phát, đọc lại và chuyển sang English khi đang phát bằng cache cũ. Đây là kiểm tra hoạt động engine/phát trong trình duyệt, không phải đánh giá chất giọng bằng người nghe.

Kiểm tra trình duyệt ở kích thước máy tính 1440 px và mô phỏng điện thoại 390 px. **Chưa thử camera/quét hoặc phát trên điện thoại thật.** Danh sách giọng trên Android/iOS phụ thuộc thiết bị; không bảo đảm mọi thiết bị đều có giọng English.

## File triển khai thay đổi

| Nhóm | File |
| --- | --- |
| Trang QR | `tra-cuu-qr.php`, `css/qr-language.css`, `js/qr-language.js` |
| Giọng đọc | `js/qr-narration.js`, `js/qr-english-narration.js`, `api/qr/narration.php` |
| Bản dịch và API | `api/helpers/qr_translation.php`, `api/tu-lieu/index.php` |
| Form quản trị | `admin/them-tu-lieu.php`, `js/admin-archives.js` |
| DB | `database/.htaccess`, `database/schema.sql`, `database/migrations/20261218_qr_bilingual.php`, `database/seed_qr_english.php`, `database/seeds/qr-english-20261218.json` |
| Kiểm thử, tài liệu | `tests/qr-bilingual.cjs`, `tests/qr-bilingual-fixtures.php`, `docs/QR-SONG-NGU.md` |

Các script hỗ trợ sao lưu/kiểm tra trong `_private_backups/qr-bilingual-20261218/` chỉ phục vụ tác vụ cục bộ, không triển khai vào web.
