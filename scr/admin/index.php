<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Tổng quan quản trị', 'Số liệu trực tiếp từ cơ sở dữ liệu và lối tắt đến các công việc thường dùng.', 'dashboard', $pageUser);
?>
<section aria-label="Thống kê hiện tại">
  <h2 class="mb-4">Tình hình lưu trữ</h2>
  <div id="admin-metrics" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" role="status" aria-live="polite">Đang tải thống kê...</div>
</section>
<section class="mt-7" aria-label="Lối tắt công việc">
  <h2 class="mb-4">Công việc quản trị</h2>
  <div class="admin-quick-links">
    <a href="them-tu-lieu.php">Quản lý tư liệu <span aria-hidden="true">↗</span></a>
    <a href="quan-ly-dan-toc.php">Quản lý dân tộc <span aria-hidden="true">↗</span></a>
    <a href="quan-ly-nguoi-dung.php">Duyệt tài khoản <span aria-hidden="true">↗</span></a>
    <a href="quan-ly-qr.php">Quản lý mã QR <span aria-hidden="true">↗</span></a>
  </div>
</section>
<?php adminPageEnd(); ?>
<script src="../js/api.js"></script><script src="../js/admin-dashboard.js"></script>
</body></html>
