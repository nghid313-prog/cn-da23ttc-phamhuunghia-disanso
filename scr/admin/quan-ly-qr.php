<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Quản lý mã QR', 'Cấp phát, theo dõi và in tem QR cho tư liệu đã xuất bản.', 'qr', $pageUser);
?>
<p id="qr-status" role="status" aria-live="polite" class="min-h-6"></p>
<section class="grid sm:grid-cols-4 gap-4" id="qr-stats">
<div class="bg-white rounded-xl p-5 shadow"><p>Tổng mã QR</p><strong id="total-qr" class="text-3xl">—</strong></div>
<div class="bg-white rounded-xl p-5 shadow"><p>Đã in tem</p><strong id="printed-qr" class="text-3xl">—</strong></div>
<div class="bg-white rounded-xl p-5 shadow"><p>Đã dán hiện trường</p><strong id="placed-qr" class="text-3xl">—</strong></div>
<div class="bg-white rounded-xl p-5 shadow"><p>Lượt quét 30 ngày</p><strong id="scans-30" class="text-3xl">—</strong></div></section>
<section class="bg-white rounded-xl p-5 shadow space-y-4 mt-6"><h2 class="text-xl font-semibold">Cấp phát mã</h2>
<form id="create-qr" class="flex flex-wrap items-end gap-3">
<label class="flex flex-col gap-1 flex-1 min-w-56">Tư liệu đã xuất bản<select name="tu_lieu_id" required class="border rounded-lg p-2"></select></label>
<label class="flex flex-col gap-1">Kiểu tem<select name="kieu_tem" class="border rounded-lg p-2"><option value="tem_bao_tang">Tem bảo tàng</option><option value="the_thuyet_minh">Thẻ thuyết minh</option><option value="sach_so">Sách số</option><option value="bang_di_tich">Bảng di tích</option></select></label>
<label class="flex flex-col gap-1">Kích thước tem<input name="kich_thuoc_tem" maxlength="50" value="60x90mm" required class="border rounded-lg p-2 w-32"></label>
<button class="bg-[#7e2112] text-white rounded-lg p-2" type="submit">Tạo mã đơn lẻ</button></form><p id="qr-create-status" role="status" aria-live="polite" class="text-sm"></p>
<details><summary class="cursor-pointer font-medium">Tạo hàng loạt</summary><p class="text-sm text-gray-600 my-2">Chọn tư liệu; những mã đã có cùng kiểu tem sẽ được bỏ qua.</p>
<div id="batch-archives" class="grid sm:grid-cols-2 gap-2 max-h-48 overflow-auto"></div>
<button id="create-batch" type="button" class="mt-3 admin-primary">Tạo QR cho tư liệu đã chọn</button><p id="qr-batch-status" role="status" aria-live="polite" class="mt-2 text-sm"></p></details></section>
<section class="bg-white rounded-xl p-5 shadow space-y-4"><div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-semibold">Sổ đăng ký QR trong MySQL</h2>
<div class="flex gap-2"><button id="print-selected" type="button" class="border rounded-lg p-2">In tem đã chọn</button><button id="refresh-qr" type="button" class="border rounded-lg p-2">Tải lại</button></div></div>
<p id="qr-list-status" role="status" aria-live="polite" class="text-sm"></p><form id="qr-filters" class="flex flex-wrap gap-2 items-end">
<label class="flex flex-col gap-1">Dân tộc<select name="dan_toc_id" class="border rounded-lg p-2"><option value="">Tất cả</option></select></label>
<label class="flex flex-col gap-1">Kiểu tem<select name="kieu_tem" class="border rounded-lg p-2"><option value="">Tất cả</option><option value="tem_bao_tang">Tem bảo tàng</option><option value="the_thuyet_minh">Thẻ thuyết minh</option><option value="sach_so">Sách số</option><option value="bang_di_tich">Bảng di tích</option></select></label>
<label class="flex flex-col gap-1">Trạng thái<select name="trang_thai_in" class="border rounded-lg p-2"><option value="">Tất cả</option><option value="chua_in">Chưa in</option><option value="da_in_tem">Đã in tem</option><option value="da_dan_hien_truong">Đã dán hiện trường</option></select></label>
<label class="flex flex-col gap-1">Lượt quét<select name="scan" class="border rounded-lg p-2"><option value="">Tất cả</option><option value="high">Từ 1.000</option></select></label>
<label class="flex flex-col gap-1 flex-1 min-w-48">Tìm kiếm<input name="q" placeholder="Mã tiếp nhận, token, tên tư liệu" class="border rounded-lg p-2"></label>
<button type="submit" class="bg-[#7e2112] text-white rounded-lg p-2">Lọc</button><button id="reset-filters" type="button" class="border rounded-lg p-2">Đặt lại</button></form>
<div class="admin-table-wrap admin-table-qr"><table class="w-full text-left text-sm"><thead class="bg-gray-100"><tr><th class="p-2"><input id="select-all" type="checkbox" aria-label="Chọn tất cả mã trên trang"></th><th class="p-2">Mã QR</th><th class="p-2">Tư liệu</th><th class="p-2">Liên kết</th><th class="p-2">Trạng thái</th><th class="p-2">Lượt quét</th><th class="p-2">Ngày giờ tạo</th><th class="p-2">Thao tác</th></tr></thead><tbody id="qr-list"></tbody></table></div>
<div class="flex gap-3 items-center"><button id="prev-page" type="button" class="border rounded-lg p-2">Trước</button><span id="page-label"></span><button id="next-page" type="button" class="border rounded-lg p-2">Sau</button></div></section>
<dialog id="edit-qr" class="rounded-xl p-6 w-full max-w-lg shadow-xl"><form id="edit-qr-form" class="space-y-3"><h2 class="text-xl font-semibold">Chỉnh sửa mã QR động</h2>
<p class="text-sm text-gray-600">Token trên tem giữ nguyên; đổi tư liệu đích chỉ sau khi tư liệu đó đã xuất bản.</p>
<input type="hidden" name="id"><label class="flex flex-col gap-1">Tư liệu đích<select name="tu_lieu_id" required class="border rounded-lg p-2"></select></label>
<label class="flex flex-col gap-1">Kiểu tem<select name="kieu_tem" class="border rounded-lg p-2"><option value="tem_bao_tang">Tem bảo tàng</option><option value="the_thuyet_minh">Thẻ thuyết minh</option><option value="sach_so">Sách số</option><option value="bang_di_tich">Bảng di tích</option></select></label>
<label class="flex flex-col gap-1">Kích thước<input name="kich_thuoc_tem" required maxlength="50" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1">Trạng thái in<select name="trang_thai_in" class="border rounded-lg p-2"><option value="chua_in">Chưa in</option><option value="da_in_tem">Đã in tem</option><option value="da_dan_hien_truong">Đã dán hiện trường</option></select></label>
<div class="flex gap-2"><button type="submit" class="bg-[#7e2112] text-white rounded-lg p-2">Lưu</button><button id="close-edit" type="button" class="border rounded-lg p-2">Đóng</button></div><p id="qr-edit-status" role="status" aria-live="polite" class="text-sm"></p></form></dialog>
<dialog id="qr-logs" class="rounded-xl p-6 w-full max-w-lg shadow-xl"><h2 class="text-xl font-semibold">Nhật ký quét QR</h2><div id="log-list" class="max-h-80 overflow-auto mt-3"></div><button id="close-logs" type="button" class="border rounded-lg p-2 mt-3">Đóng</button></dialog>
<?php adminPageEnd(); ?><script src="../js/api.js"></script><script src="../js/vendor/qrcode.js"></script><script src="../js/admin-qr.js?v=20261201"></script></body></html>
