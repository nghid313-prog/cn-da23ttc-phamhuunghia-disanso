<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Quản lý chủ đề', 'Cập nhật danh mục chủ đề dùng trong biên mục tư liệu và trang công khai.', 'topics', $pageUser);
?>
<section class="bg-white mt-5" aria-labelledby="topic-list-heading">
  <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
    <div><h2 id="topic-list-heading">Danh sách chủ đề</h2><p class="text-sm text-gray-600 mt-1">Chọn một dòng để sửa. Có thể tạm ẩn chủ đề khỏi danh mục công khai; tư liệu và liên kết cũ vẫn được giữ. Không xóa chủ đề đang có tư liệu.</p></div>
    <button id="topic-new" type="button" class="admin-secondary">＋ Thêm chủ đề</button>
  </div>
  <form id="topic-filter" class="flex flex-wrap gap-3 items-end mb-4">
    <label class="flex flex-col gap-1 min-w-[230px] flex-1">Tìm theo mã, tên hoặc mô tả<input name="q" type="search" placeholder="Nhập tên chủ đề"></label>
    <label class="flex flex-col gap-1 min-w-[150px]">Trạng thái<select name="trang_thai"><option value="-1">Tất cả</option><option value="1">Đang hiển thị</option><option value="0">Đã ẩn</option></select></label>
    <button type="submit" class="admin-secondary">Tìm kiếm</button>
  </form>
  <p id="topic-list-status" role="status" aria-live="polite" class="text-sm mb-3"></p>
  <div class="admin-table-wrap"><table><thead><tr><th>Mã</th><th>Tên chủ đề</th><th>Loại hình</th><th>Tư liệu tham chiếu</th><th>Trạng thái</th><th>Ngày giờ tạo</th><th>Thao tác</th></tr></thead><tbody id="topic-rows"><tr><td colspan="7">Đang tải danh mục...</td></tr></tbody></table></div>
  <div class="flex flex-wrap items-center justify-between gap-3 mt-4"><p id="topic-page-info" class="text-sm text-gray-600"></p><div class="flex gap-2"><button id="topic-prev" type="button" class="admin-secondary">← Trước</button><button id="topic-next" type="button" class="admin-secondary">Sau →</button></div></div>
</section>
<section class="bg-white mt-6" id="topic-editor" aria-labelledby="topic-form-heading">
  <div class="mb-5"><h2 id="topic-form-heading">Thêm chủ đề</h2><p class="text-sm text-gray-600 mt-1">Chỉ nhập thông tin đã được xác nhận; mô tả và ảnh có thể để trống.</p></div>
  <form id="topic-form" class="space-y-5">
    <div class="grid sm:grid-cols-2 gap-4">
      <label class="flex flex-col gap-1">Mã chủ đề *<input name="ma_chu_de" required maxlength="50" pattern="[a-z0-9_-]+" title="Chữ thường không dấu, số, gạch ngang hoặc gạch dưới"></label>
      <label class="flex flex-col gap-1">Tên chủ đề *<input name="ten_chu_de" required maxlength="150"></label>
      <label class="flex flex-col gap-1">Loại hình di sản *<select name="loai_hinh" required><option value="phi_vat_the">Di sản phi vật thể</option><option value="vat_the">Di sản vật thể</option><option value="tri_thuc">Tri thức bản địa</option></select></label>
      <label class="flex flex-col gap-1">Trạng thái hiển thị<select name="trang_thai"><option value="1">Đang hiển thị</option><option value="0">Tạm ẩn</option></select></label>
      <label class="flex flex-col gap-1">Thứ tự hiển thị<input name="thu_tu" type="number" min="0" max="65535" step="1" value="0"></label>
      <label class="flex flex-col gap-1 sm:col-span-2">Mô tả<textarea name="mo_ta" rows="4" maxlength="16000"></textarea></label>
      <input name="anh_dai_dien" type="hidden">
    </div>
    <div class="admin-action-row"><button id="topic-save" type="submit" class="admin-primary">Thêm chủ đề</button><button id="topic-cancel" type="button" class="admin-secondary hidden">Hủy chỉnh sửa</button><p id="topic-form-status" role="status" aria-live="polite"></p></div>
  </form>
  <div class="mt-6 border-t pt-5" aria-labelledby="topic-image-heading">
    <h3 id="topic-image-heading" class="font-semibold text-lg">Tải ảnh đại diện từ máy</h3>
    <p class="text-sm text-gray-600 mt-1">Lưu chủ đề trước khi tải ảnh. Hỗ trợ JPEG, PNG, WebP tối đa 10 MB. Ảnh mới được lưu ngay sau khi tải lên; ảnh cũ được giữ trong kho tệp.</p>
    <div class="mt-4"><img id="topic-image-preview" class="hidden max-w-full max-h-72 rounded-lg border object-contain" alt="Ảnh đại diện đang xem trước"><p id="topic-image-empty" class="text-sm text-gray-600">Chưa có ảnh đại diện.</p></div>
    <form id="topic-image-form" class="mt-4 flex flex-wrap items-end gap-3">
      <label class="flex flex-col gap-1 min-w-0 flex-1">Chọn ảnh từ máy<input name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required></label>
      <button id="topic-image-upload" type="submit" class="admin-primary" disabled>Tải ảnh lên</button>
      <p id="topic-image-status" role="status" aria-live="polite" class="w-full text-sm"></p>
    </form>
  </div>
</section>
<?php adminPageEnd(); ?>
<script src="../js/api.js?v=20261201"></script><script src="../js/admin-topics.js?v=20261201"></script>
</body></html>
