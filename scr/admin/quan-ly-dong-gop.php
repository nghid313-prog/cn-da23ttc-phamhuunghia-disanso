<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Quản lý đóng góp', 'Tiếp nhận, duyệt hoặc xóa đóng góp và theo dõi phản hồi email gửi người đóng góp; chỉ quản trị viên xem được nội dung và thông tin liên hệ.', 'contributions', $pageUser);
?>
<section class="bg-white">
  <h2>Đóng góp gửi đến</h2>
  <form id="contribution-filter" class="flex flex-wrap gap-3 items-end my-4">
    <label class="flex flex-col gap-1 flex-1">Tìm tiêu đề, tên hoặc email<input type="search" name="q"></label>
    <label class="flex flex-col gap-1">Trạng thái
      <select name="trang_thai">
        <option value="">Tất cả</option>
        <option value="cho_xem">Chờ xem</option>
        <option value="da_xem">Đã xem</option>
        <option value="da_duyet">Đã duyệt</option>
        <option value="da_xu_ly">Đã xử lý (dữ liệu cũ)</option>
      </select>
    </label>
    <button type="submit" class="admin-secondary">Tìm kiếm</button>
  </form>
  <p id="contribution-list-status" role="status" aria-live="polite"></p>
  <div class="admin-table-wrap">
    <table>
      <thead>
        <tr>
          <th>Tiêu đề</th>
          <th>Người gửi</th>
          <th>Ngày giờ gửi</th>
          <th>Trạng thái</th>
          <th>Email phản hồi</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody id="contribution-rows"></tbody>
    </table>
  </div>
  <div class="flex items-center justify-between gap-3 mt-4">
    <button id="contribution-prev" type="button" class="admin-secondary">Trước</button>
    <span id="contribution-page"></span>
    <button id="contribution-next" type="button" class="admin-secondary">Sau</button>
  </div>
</section>

<section id="contribution-detail" class="bg-white mt-6" hidden aria-labelledby="contribution-detail-title">
  <h2 id="contribution-detail-title"></h2>
  <dl id="contribution-metadata" class="mt-4"></dl>
  <h3 class="font-semibold mt-4">Nội dung gửi</h3>
  <p id="contribution-content" class="whitespace-pre-wrap break-words mt-3"></p>
  <section id="contribution-image-section" hidden aria-labelledby="contribution-images-title" class="mt-5">
    <h3 id="contribution-images-title" class="font-semibold">Hình ảnh đính kèm</h3>
    <p id="contribution-image-source" class="mt-2 break-words"></p>
    <div id="contribution-admin-images" class="contribution-admin-images"></div>
  </section>

  <div class="contribution-admin-feedback mt-5">
    <label for="contribution-feedback-note" class="font-semibold block">Ghi chú phản hồi gửi kèm email (không bắt buộc)</label>
    <textarea id="contribution-feedback-note" rows="3" maxlength="1000" class="mt-2 w-full" placeholder="Nhập ghi chú hoặc lý do để gửi kèm trong email khi duyệt hoặc xóa..."></textarea>
    <p class="contribution-admin-hint mt-2">
      Đánh dấu đã xem <strong>không gửi email</strong>. Duyệt đóng góp chỉ ghi nhận kết quả tiếp nhận (<strong>không tự công bố lên kho tư liệu</strong>) và gửi email thông báo đã duyệt. Xóa đóng góp sẽ <strong>xóa vĩnh viễn bản ghi và ảnh đính kèm</strong> không còn nơi khác sử dụng.
    </p>
    <div id="contribution-delete-approved-wrap" class="contribution-approved-delete-opt mt-3" hidden>
      <label class="flex items-start gap-2 cursor-pointer">
        <input id="contribution-delete-send-mail" type="checkbox">
        <span>Đóng góp này đã được duyệt trước đó. Mặc định khi xóa sẽ <strong>không gửi</strong> email “đã xóa”. Chỉ tích ô này nếu bạn chủ động muốn gửi thêm email thông báo đã xóa cho người gửi.</span>
      </label>
    </div>
  </div>

  <div class="flex flex-wrap gap-3 mt-5">
    <button id="contribution-mark-viewed" type="button" class="admin-secondary" data-contribution-state="da_xem">Đánh dấu đã xem</button>
    <button id="contribution-approve" type="button" class="admin-primary">Duyệt đóng góp</button>
    <button id="contribution-delete" type="button" class="admin-danger">Xóa đóng góp</button>
  </div>
  <p id="contribution-detail-status" role="status" aria-live="polite" class="mt-3"></p>

  <section id="contribution-detail-notifications-wrap" class="mt-5" hidden aria-labelledby="contribution-detail-notifications-title">
    <h3 id="contribution-detail-notifications-title" class="font-semibold">Lịch sử email phản hồi của đóng góp này</h3>
    <div id="contribution-detail-notifications" class="contribution-detail-notifications mt-2"></div>
  </section>
</section>

<section id="contribution-notifications-section" class="bg-white mt-6" aria-labelledby="contribution-notifications-title">
  <h2 id="contribution-notifications-title">Lịch sử &amp; trạng thái gửi email phản hồi</h2>
  <p class="contribution-admin-hint mt-2">Lưu thông tin tối thiểu để theo dõi kết quả gửi email và gửi lại khi gặp lỗi, bao gồm cả các đóng góp đã bị xóa.</p>
  <form id="notification-filter" class="flex flex-wrap gap-3 items-end my-4">
    <label class="flex flex-col gap-1 flex-1">Tìm mã đóng góp, tiêu đề hoặc Gmail<input type="search" name="q"></label>
    <label class="flex flex-col gap-1">Trạng thái gửi
      <select name="trang_thai_gui">
        <option value="">Tất cả</option>
        <option value="needs_retry">Cần gửi lại (chờ / lỗi)</option>
        <option value="failed">Gửi lỗi</option>
        <option value="pending">Đang chờ</option>
        <option value="sending">Đang gửi</option>
        <option value="sent">Đã gửi</option>
      </select>
    </label>
    <label class="flex flex-col gap-1">Kết quả
      <select name="loai_ket_qua">
        <option value="">Tất cả</option>
        <option value="da_duyet">Đã duyệt</option>
        <option value="da_xoa">Đã xóa</option>
      </select>
    </label>
    <button type="submit" class="admin-secondary">Lọc</button>
  </form>
  <p id="notification-list-status" role="status" aria-live="polite"></p>
  <div class="admin-table-wrap">
    <table>
      <thead>
        <tr>
          <th>Đóng góp</th>
          <th>Gmail nhận</th>
          <th>Kết quả</th>
          <th>Trạng thái gửi</th>
          <th>Lần thử &amp; thời gian</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody id="notification-rows"></tbody>
    </table>
  </div>
  <div class="flex items-center justify-between gap-3 mt-4">
    <button id="notification-prev" type="button" class="admin-secondary">Trước</button>
    <span id="notification-page"></span>
    <button id="notification-next" type="button" class="admin-secondary">Sau</button>
  </div>
</section>
<?php adminPageEnd(); ?>
<link rel="stylesheet" href="../css/contribution-admin-images.css?v=20261229-feedback"><script src="../js/api.js?v=20261201"></script><script src="../js/admin-contributions.js?v=20261229-feedback"></script></body></html>
