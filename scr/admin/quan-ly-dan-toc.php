<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Quản lý dân tộc', 'Cập nhật danh mục dân tộc dùng trong biên mục tư liệu và trang công khai.', 'ethnic', $pageUser);
?>
<section class="bg-white mt-5" aria-labelledby="ethnic-list-heading">
  <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
    <div><h2 id="ethnic-list-heading">Danh mục trong MySQL</h2><p class="text-sm text-gray-600 mt-1">Chọn một dòng để sửa. Dân tộc đang gắn với tư liệu không thể ẩn.</p></div>
    <button id="ethnic-new" type="button" class="admin-secondary">＋ Thêm dân tộc</button>
  </div>
  <form id="ethnic-filter" class="flex flex-wrap gap-3 items-end mb-4">
    <label class="flex flex-col gap-1 min-w-[230px] flex-1">Tìm theo tên hoặc tên gọi khác<input name="q" type="search" placeholder="Nhập tên dân tộc"></label>
    <label class="flex flex-col gap-1 min-w-[150px]">Trạng thái<select name="trang_thai"><option value="-1">Tất cả</option><option value="1">Đang hiển thị</option><option value="0">Đã ẩn</option></select></label>
    <button type="submit" class="admin-secondary">Tìm kiếm</button>
  </form>
  <p id="ethnic-list-status" role="status" aria-live="polite" class="text-sm mb-3"></p>
  <div class="admin-table-wrap"><table><thead><tr><th>Mã</th><th>Tên dân tộc</th><th>Ngữ hệ / địa bàn</th><th>Tư liệu tham chiếu</th><th>Trạng thái</th><th>Ngày giờ tạo</th><th>Thao tác</th></tr></thead><tbody id="ethnic-rows"><tr><td colspan="7">Đang tải danh mục...</td></tr></tbody></table></div>
  <div class="flex flex-wrap items-center justify-between gap-3 mt-4"><p id="ethnic-page-info" class="text-sm text-gray-600"></p><div class="flex gap-2"><button id="ethnic-prev" type="button" class="admin-secondary">← Trước</button><button id="ethnic-next" type="button" class="admin-secondary">Sau →</button></div></div>
</section>
<section class="bg-white mt-6" id="ethnic-editor" aria-labelledby="ethnic-form-heading">
  <div class="mb-5"><h2 id="ethnic-form-heading">Thêm dân tộc</h2><p class="text-sm text-gray-600 mt-1">Chỉ nhập thông tin đã được xác nhận; mô tả và ảnh có thể để trống.</p></div>
  <form id="ethnic-form" class="space-y-5">
    <div class="grid sm:grid-cols-2 gap-4">
      <label class="flex flex-col gap-1"><span>Mã dân tộc <span class="text-red-700">*</span></span><input name="ma_dan_toc" required maxlength="50" pattern="[a-z0-9_-]+" title="Chữ thường không dấu, số, dấu gạch ngang hoặc gạch dưới"></label>
      <label class="flex flex-col gap-1"><span>Tên dân tộc <span class="text-red-700">*</span></span><input name="ten_dan_toc" required maxlength="100"></label>
      <label class="flex flex-col gap-1"><span>Nhóm ngữ hệ <span class="text-red-700">*</span></span><input name="nhom_ngu_he" required maxlength="100"></label>
      <label class="flex flex-col gap-1"><span>Địa bàn cư trú <span class="text-red-700">*</span></span><input name="dia_ban_cu_tru" required maxlength="255"></label>
      <label class="flex flex-col gap-1">Tên gọi khác<input name="ten_goi_khac" maxlength="255"></label>
      <label class="flex flex-col gap-1">Dân số ước tính<input name="dan_so_uoc_tinh" type="number" min="0" step="1" placeholder="Để trống nếu chưa có số liệu"></label>
      <label class="flex flex-col gap-1">Thứ tự hiển thị<input name="thu_tu" type="number" min="0" max="65535" step="1" value="0"></label>
      <label class="flex flex-col gap-1">Trạng thái<select name="trang_thai"><option value="1">Đang hiển thị</option><option value="0">Tạm ẩn</option></select></label>
      <label class="flex flex-col gap-1 sm:col-span-2">Đường dẫn ảnh đại diện (không bắt buộc)<input name="anh_dai_dien" type="text" maxlength="500" placeholder="Chỉ nhập URL hoặc đường dẫn ảnh đã được xác nhận"></label>
      <label class="flex flex-col gap-1 sm:col-span-2">Đặc điểm văn hóa (không bắt buộc)<textarea name="dac_diem_van_hoa" rows="4" placeholder="Để trống nếu chưa có nội dung đã kiểm chứng"></textarea></label>
    </div>
    <div class="admin-action-row"><button id="ethnic-save" type="submit" class="admin-primary">Thêm dân tộc</button><button id="ethnic-cancel" type="button" class="admin-secondary hidden">Hủy chỉnh sửa</button><p id="ethnic-form-status" role="status" aria-live="polite"></p></div>
  </form>
  <div class="mt-6 border-t pt-5" aria-labelledby="ethnic-image-heading">
    <h3 id="ethnic-image-heading" class="font-semibold text-lg">Tải ảnh đại diện từ máy</h3>
    <p class="text-sm text-gray-600 mt-1">Lưu dân tộc trước khi tải ảnh. Hỗ trợ JPEG, PNG, WebP tối đa 10 MB. Ô URL ảnh phía trên vẫn dùng được.</p>
    <div class="mt-4"><img id="ethnic-image-preview" class="hidden max-w-full max-h-72 rounded-lg border object-contain" alt="Ảnh đại diện đang xem trước"><p id="ethnic-image-empty" class="text-sm text-gray-600">Chưa có ảnh đại diện.</p></div>
    <form id="ethnic-image-form" class="mt-4 flex flex-wrap items-end gap-3">
      <label class="flex flex-col gap-1 min-w-0 flex-1">Chọn ảnh từ máy<input name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required></label>
      <button id="ethnic-image-upload" type="submit" class="admin-primary" disabled>Tải ảnh lên</button>
      <p id="ethnic-image-status" role="status" aria-live="polite" class="w-full text-sm"></p>
    </form>
  </div>
</section>
<?php adminPageEnd(); ?>
<script src="../js/api.js?v=20261201"></script><script src="../js/admin-ethnic.js?v=20261201"></script>
</body></html>
