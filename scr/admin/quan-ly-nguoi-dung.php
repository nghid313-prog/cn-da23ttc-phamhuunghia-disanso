<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
require_once __DIR__ . '/../api/helpers/avatar.php';
$pageUser = requirePageRole(['admin']);
$avatarCsrf = avatarCsrfToken((int)$pageUser['id']);
adminPageStart('Quản lý người dùng', 'Xem tài khoản hiện có, kích hoạt người dùng chờ duyệt và khóa tài khoản khi cần.', 'users', $pageUser);
?>
<section class="bg-white">
  <div class="flex flex-wrap items-end justify-between gap-4 mb-5"><div><h2>Danh sách tài khoản</h2><p class="text-sm text-gray-600 mt-1">Các thay đổi trạng thái được lưu trực tiếp vào MySQL.</p></div></div>
  <form id="users-filters" class="grid sm:grid-cols-2 gap-3 mb-4" role="search">
    <label class="flex flex-col gap-1">Tìm tên hoặc email<input name="q" type="search" placeholder="Nhập tên hoặc email"></label>
    <label class="flex flex-col gap-1">Trạng thái<select name="state"><option value="">Tất cả trạng thái</option><option value="pending">Chờ duyệt</option><option value="active">Đang hoạt động</option><option value="locked">Đã khóa</option></select></label>
  </form>
  <p id="users-status" role="status" aria-live="polite" class="mb-3 text-sm text-gray-600">Đang tải tài khoản...</p>
  <div class="admin-table-wrap"><table><thead><tr><th>Người dùng</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày giờ tạo</th><th>Thao tác</th></tr></thead><tbody id="users-list"></tbody></table></div>
<div class="flex items-center justify-between gap-3 mt-4"><button id="users-prev" type="button" class="admin-secondary">Trước</button><span id="users-page"></span><button id="users-next" type="button" class="admin-secondary">Sau</button></div>
</section>
<section class="bg-white admin-avatar-review" data-csrf="<?= htmlspecialchars($avatarCsrf, ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="avatar-review-heading">
  <h2 id="avatar-review-heading">Duyệt ảnh đại diện</h2>
  <p>Kiểm tra trực tiếp từng ảnh. Từ chối ảnh 18+, khỏa thân, bạo lực, chữ hoặc hình phản cảm và ảnh không phù hợp với website văn hóa.</p>
  <p id="avatar-review-status" role="status" aria-live="polite">Đang tải ảnh chờ duyệt...</p>
  <div id="avatar-review-list" class="admin-avatar-list"></div>
</section>
<?php adminPageEnd(); ?>
<script src="../js/api.js?v=20261201"></script><script src="../js/admin-users.js?v=20261201"></script><script src="../js/admin-avatars.js?v=20261010"></script>
</body></html>
