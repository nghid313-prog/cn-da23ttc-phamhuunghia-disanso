# Mở QR trên điện thoại

## Cách dùng hiện tại: HTTPS ngrok

Trong `.env` riêng của project Docker, đặt `HERITAGE_SITE_URL` thành địa chỉ HTTPS ngrok đang chuyển tiếp đến `http://localhost:8082`, kèm `/du_an_van_hoa`. Mở `http://127.0.0.1:4040/api/tunnels` trên laptop để xác nhận tunnel còn chạy và trỏ đến cổng 8082. Chạy `docker compose up -d web` sau khi đổi `.env`, rồi tải lại `admin/quan-ly-qr.php` và xuất QR mới. Điện thoại có thể dùng mạng di động hoặc Wi-Fi.

Trên laptop, `http://localhost:8082/du_an_van_hoa/` vẫn hoạt động. Địa chỉ QR chỉ quyết định nơi mã dẫn tới; đăng nhập Google có cấu hình origin riêng.

## Nếu muốn dùng IP LAN thay ngrok

1. Dùng `ipconfig` để lấy IPv4 của **Wi-Fi đang kết nối**. Không dùng IP cũ theo trí nhớ; DHCP có thể đổi địa chỉ.
2. Xác nhận Docker publish web trên cổng `8082:80` và laptop mở được cả `http://localhost:8082/du_an_van_hoa/` lẫn `http://<IP-WI-FI>:8082/du_an_van_hoa/`.
3. Điện thoại phải ở cùng Wi-Fi, không dùng mạng khách/VPN có chặn thiết bị nội bộ. Với Wi-Fi tin cậy, dùng profile Windows **Private** và chỉ cho phép inbound TCP 8082 trên Private nếu firewall đang chặn. Không cần mở cổng database.
4. Đặt `HERITAGE_SITE_URL=http://<IP-WI-FI>:8082/du_an_van_hoa` trong `.env`, chạy `docker compose up -d web`, tải lại trang admin QR rồi xuất mã mới.

QR trong MySQL giữ token và đường dẫn tương đối. SVG/PNG được tạo trong trình duyệt từ URL API trả về **tại lúc xuất**. Tem đã in hoặc ảnh QR đã tải có `localhost` hay IP cũ không tự cập nhật; phải xuất/in lại. Khi IP hoặc domain ngrok đổi, cập nhật `.env` và xuất lại mã. Không cần sửa token hoặc bản ghi QR.
