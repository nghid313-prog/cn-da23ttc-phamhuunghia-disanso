<?php
require_once __DIR__ . '/../api/helpers/page_auth.php';
require_once __DIR__ . '/../api/helpers/video.php';
require_once __DIR__ . '/_shell.php';
$pageUser = requirePageRole(['admin']);
adminPageStart('Quản lý tư liệu', 'Biên mục, xuất bản và quản lý tệp của tư liệu trong kho lưu trữ.', 'archives', $pageUser);
?>
<div class="flex justify-end mb-4"><button id="new-archive" type="button" class="admin-secondary">＋ Tạo hồ sơ mới</button></div>
<p id="admin-status" role="status" aria-live="polite" class="mt-5"></p>
<section class="bg-white rounded-xl shadow-sm p-6 mt-5"><div class="flex flex-wrap gap-4 items-center mb-5"><h2 class="text-xl font-semibold">Biên mục: <span id="current-id">Hồ sơ mới</span></h2><span id="current-state" class="text-gray-600">Chưa lưu</span></div>
<form id="heritage-entry-form" class="space-y-6"><div class="grid sm:grid-cols-2 gap-4">
<label class="flex flex-col gap-1 text-sm">Tên tư liệu<input name="item_name" required maxlength="255" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Tên bản địa<input name="item_native_name" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Dân tộc<select name="ethnic_group" required class="border rounded-lg p-2"><option value="">Chọn dân tộc</option></select></label>
<label class="flex flex-col gap-1 text-sm">Chủ đề<select name="heritage_theme" required class="border rounded-lg p-2"><option value="">Chọn chủ đề</option></select></label>
<label class="flex flex-col gap-1 text-sm">Loại tư liệu<select name="media_type" required class="border rounded-lg p-2">
<option value="audio_lossless">Âm thanh lossless</option><option value="scan_8k">Scan 8K</option><option value="doc_manuscript">Bản thảo</option>
<option value="video_field_4k">Video 4K</option><option value="3d_mesh">Mô hình 3D</option><option value="hinh_anh">Hình ảnh</option></select></label>
<label class="flex flex-col gap-1 text-sm">Quyền truy cập<select name="access_tier" class="border rounded-lg p-2">
<option value="open_access">Công khai</option><option value="academic_only">Học thuật</option><option value="sacred_restricted">Hạn chế tâm linh</option></select></label>
</div><details class="admin-details"><summary>Siêu dữ liệu Dublin Core và ghi chú chuyên môn</summary><div class="grid sm:grid-cols-2 gap-4"><label class="flex flex-col gap-1 text-sm">dc:title<input name="dc_title" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:creator<input name="dc_creator" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:contributor<input name="dc_contributor" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:publisher<input name="dc_publisher" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:date<input name="dc_date" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:format<input name="dc_format" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:identifier<input name="dc_identifier" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:language<input name="dc_language" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:coverage.spatial<input name="dc_coverage_spatial" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:rights<input name="dc_rights" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:subject<input name="dc_subject" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:source<input name="dc_source" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:type<input name="dc_type" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">dc:relation · Liên kết liên quan chung<input name="dc_relation" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">Tọa độ GPS<input name="toa_do_gps" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">Thiết bị số hóa<input name="thiet_bi_so_hoa" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">Đơn vị lưu trữ gốc<input name="don_vi_luu_tru_goc" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">URL ảnh chính<input name="anh_chinh" type="text" class="border rounded-lg p-2" maxlength="255"></label><label class="flex flex-col gap-1 text-sm">URL âm thanh xem trước<input name="audio_preview" type="text" class="border rounded-lg p-2" maxlength="255"></label>
<label class="sm:col-span-2 flex flex-col gap-1 text-sm">dc:description<textarea name="dc_description" rows="3" class="border rounded-lg p-2"></textarea></label>
<label class="sm:col-span-2 flex flex-col gap-1 text-sm">Trích lời nghệ nhân<textarea name="trich_loi_nghe_nhan" rows="2" class="border rounded-lg p-2"></textarea></label>
<label class="sm:col-span-2 flex flex-col gap-1 text-sm">Ý nghĩa nghệ thuật<textarea name="y_nghia_nghe_thuat" rows="2" class="border rounded-lg p-2"></textarea></label>
</div></details><section class="rounded-lg border border-[#dec0ba] bg-[#fffaf7] p-4" aria-labelledby="linked-videos-heading">
<h2 id="linked-videos-heading" class="text-lg font-semibold">Video liên kết</h2>
<p class="text-sm text-gray-600 mt-1">Nhập liên kết HTTPS để mở video tại trang nguồn. Có thể để trống thông tin chưa rõ; không cần tải video lên.</p>
<div id="linked-video-list" class="space-y-4 mt-4"></div>
<button id="add-linked-video" type="button" class="admin-secondary mt-3">＋ Thêm video liên kết</button>
<p class="text-sm text-gray-600 mt-2">Bấm “Lưu hồ sơ” để lưu các thay đổi, bao gồm việc xóa liên kết.</p>
</section><section class="rounded-lg border border-[#dec0ba] bg-[#fffaf7] p-4" aria-labelledby="english-heading">
<h2 id="english-heading" class="text-lg font-semibold">English · Nội dung trang QR</h2>
<p class="text-sm text-gray-600 mt-2">Nhập đủ tiêu đề và nội dung tiếng Anh để bật bản dịch trên QR. Dùng chung QR cũ. Bỏ trống một trong hai trường nếu chưa sẵn sàng công bố bản dịch. Thông tin bổ sung chưa dịch sẽ không hiện ở bản English.</p>
<label class="flex flex-col gap-2 text-sm font-semibold mt-4">Tiêu đề tiếng Anh<input name="ten_tu_lieu_en" maxlength="255" lang="en" class="border rounded-lg p-3 font-normal"></label>
<label class="flex flex-col gap-2 text-sm font-semibold mt-4">Giới thiệu / nội dung tiếng Anh<textarea name="gioi_thieu_en" rows="12" maxlength="10000" lang="en" class="border rounded-lg p-3 font-normal" placeholder="Write the English QR content here. Keep the same facts as the Vietnamese version."></textarea></label>
<details class="mt-4"><summary class="cursor-pointer font-semibold">Thông tin bổ sung tiếng Anh (không bắt buộc)</summary><div class="grid sm:grid-cols-2 gap-4 mt-3"><label class="flex flex-col gap-1 text-sm">Tên bản địa / cách diễn đạt tiếng Anh<input name="qr_en_ten_ban_dia" maxlength="255" lang="en" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Chủ đề<input name="qr_en_ten_chu_de" maxlength="255" lang="en" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Tác giả<input name="qr_en_dc_creator" maxlength="255" lang="en" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Thời gian<input name="qr_en_dc_date" maxlength="255" lang="en" class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1 text-sm">Địa điểm<input name="qr_en_dc_coverage_spatial" maxlength="255" lang="en" class="border rounded-lg p-2"></label>
</div></details><p class="text-sm text-gray-600 mt-3">Bấm “Lưu hồ sơ” để lưu bản dịch vào DB. English sử dụng giọng tiếng Anh có sẵn của trình duyệt; nếu thiết bị không có giọng phù hợp, khách vẫn đọc được văn bản.</p></section><div class="admin-action-row"><button id="save-archive" type="submit" class="admin-primary">Lưu hồ sơ</button>
<button id="publish-archive" type="button" class="admin-secondary">Xuất bản</button><button id="unpublish-archive" type="button" class="admin-secondary">Chuyển về nháp</button><a id="view-archive-qr" class="admin-secondary" hidden target="_blank" rel="noopener noreferrer">Xem QR</a><button id="delete-archive" type="button" class="admin-danger">Xóa tư liệu</button>
<p id="archive-action-status" role="status" aria-live="polite" class="w-full text-sm min-h-[1.25rem]"></p></div></form></section>
<section class="bg-white rounded-xl shadow-sm p-6 mt-6"><h2 class="text-xl font-semibold">Ảnh chính của tư liệu</h2>
<p class="text-sm text-gray-600 mt-1">Lưu hồ sơ trước khi tải ảnh. Hỗ trợ JPEG, PNG, WebP tối đa 10 MB. Có thể tiếp tục nhập URL ảnh chính trong biểu mẫu phía trên.</p>
<div class="mt-4"><img id="main-image-preview" class="hidden max-w-full max-h-72 rounded-lg border object-contain" alt="Ảnh chính xem trước"><p id="main-image-empty" class="text-sm text-gray-600">Chưa có ảnh chính để xem trước.</p></div>
<form id="main-image-form" class="flex flex-wrap items-end gap-3 mt-4"><label class="flex flex-col gap-1 text-sm">Chọn ảnh từ máy<input name="file" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required class="border rounded-lg p-2 max-w-full"></label>
<button type="submit" class="bg-[#7e2112] text-white px-4 py-2 rounded-lg">Tải ảnh chính</button></form>
<p id="main-image-status" role="status" aria-live="polite" class="mt-3 text-sm min-h-[1.25rem]"></p>
<p class="text-xs text-gray-600">Khi thay ảnh, ảnh cũ do hệ thống tải lên vẫn nằm trong danh sách tệp đính kèm để tránh mất dữ liệu đang được tham chiếu.</p></section>
<section id="supplementary-editor" class="bg-white rounded-xl shadow-sm p-6 mt-6" aria-labelledby="supplementary-heading">
<h2 id="supplementary-heading" class="text-xl font-semibold">Ảnh phụ của tư liệu</h2>
<p class="text-sm text-gray-600 mt-2">Chỉ hiện trong trang chi tiết, không thay ảnh chính. Lưu hồ sơ trước khi thêm ảnh. Chọn nhiều ảnh JPEG, PNG, WebP, tối đa 10 MB mỗi ảnh; ảnh được tải lần lượt.</p>
<div class="flex flex-wrap items-end gap-3 mt-4"><label class="flex flex-col gap-1 min-w-0 flex-1">Chọn ảnh phụ từ máy<input id="supplementary-picker" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" disabled></label><button id="supplementary-upload" type="button" class="admin-primary" disabled>Tải các ảnh đã chọn</button></div>
<ul id="supplementary-queue" class="gallery-upload-queue" aria-label="Tiến độ tải từng ảnh"></ul>
<p id="supplementary-status" role="status" aria-live="polite" class="text-sm mt-3"></p>
<ul id="supplementary-list" class="gallery-editor-list"></ul>
<button id="supplementary-save" type="button" class="admin-secondary mt-4" disabled>Lưu chú thích và thứ tự ảnh</button>
<p class="text-sm text-gray-600 mt-2">Ảnh được lưu ngay khi tải lên. Chú thích, nguồn và thứ tự được lưu bằng nút trên hoặc “Lưu hồ sơ”.</p>
</section>

<section class="bg-white rounded-xl shadow-sm p-6 mt-6"><h2 class="text-xl font-semibold">Video tải lên</h2>
<p class="text-sm text-gray-600 mt-1">Lưu hồ sơ trước khi tải video. Hỗ trợ MP4 với hình H.264 và âm thanh AAC (nếu có), tối đa <?= htmlspecialchars((string)round(videoUploadLimitBytes() / 1048576, 1), ENT_QUOTES, 'UTF-8') ?> MB trên máy chủ này. PHP hiện đặt upload_max_filesize=<?= htmlspecialchars((string)ini_get('upload_max_filesize'), ENT_QUOTES, 'UTF-8') ?> và post_max_size=<?= htmlspecialchars((string)ini_get('post_max_size'), ENT_QUOTES, 'UTF-8') ?>. Video của tư liệu chưa xuất bản hoặc bị giới hạn quyền chỉ phát cho người đủ quyền.</p>
<form id="video-form" class="flex flex-wrap gap-3 items-end mt-4" data-max-bytes="<?= videoUploadLimitBytes() ?>">
<label class="flex flex-col gap-1">Chọn video MP4<input name="file" type="file" accept=".mp4,video/mp4" required class="border rounded-lg p-2 max-w-full"></label>
<label class="flex flex-col gap-1">Chú thích video<input name="chu_thich_file" type="text" maxlength="255" class="border rounded-lg p-2"></label>
<button type="submit" class="admin-primary">Tải video lên</button></form>
<p id="video-upload-status" role="status" aria-live="polite" class="mt-3 text-sm min-h-[1.25rem]"></p></section>
<section class="bg-white rounded-xl shadow-sm p-6 mt-6"><h2 class="text-xl font-semibold">MP3 giọng đọc giới thiệu</h2>
<p class="text-sm text-gray-600 mt-1">Trang QR tự tạo giọng đọc tiếng Việt từ nội dung tư liệu, không cần tải MP3 thủ công. Biểu mẫu này chỉ giữ để quản lý các tệp giọng đọc đã có; tệp mới không thay lời đọc tự động trên QR và tách biệt với MP3 tư liệu gốc.</p>
<form id="narration-form" class="flex flex-wrap gap-3 items-end mt-4">
<label class="flex flex-col gap-1">Ngôn ngữ<select name="lang" class="border rounded-lg p-2"><option value="vi">Tiếng Việt</option><option value="en">English</option></select></label>
<label class="flex flex-col gap-1">Chọn MP3<input name="file" type="file" accept=".mp3,audio/mpeg" required class="border rounded-lg p-2 max-w-full"></label>
<button type="submit" class="admin-primary">Tải giọng đọc</button></form>
<p id="narration-upload-status" role="status" aria-live="polite" class="mt-3 text-sm min-h-[1.25rem]"></p>
<div id="narration-files" class="mt-4 text-sm">Lưu hồ sơ trước khi tải giọng đọc.</div></section>
<section class="bg-white rounded-xl shadow-sm p-6 mt-6"><h2 class="text-xl font-semibold">Tệp đính kèm</h2>
<p class="text-sm text-gray-600 mt-1">Âm thanh hỗ trợ MP3, WAV, FLAC; MP3 phù hợp nhất để nghe trên trình duyệt. Bỏ chọn “Tệp gốc” để dùng tệp tải lên làm bản nghe thử. Video dùng biểu mẫu riêng phía trên. Các tệp khác theo giới hạn API 50 MB và giới hạn PHP hiện tại.</p>
<form id="file-form" class="flex flex-wrap gap-3 items-end mt-4"><label class="flex flex-col gap-1">Chọn tệp<input name="file" type="file" required class="border rounded-lg p-2"></label>
<label class="flex flex-col gap-1">Loại tệp<select name="loai_file" class="border rounded-lg p-2"><option value="document">PDF</option><option value="image">Ảnh</option><option value="audio">Âm thanh</option><option value="model_3d">3D</option></select></label>
<label class="flex flex-col gap-1">Chú thích<input name="chu_thich_file" class="border rounded-lg p-2"></label>
<label class="flex items-center gap-1"><input name="la_master_file" value="1" type="checkbox"> Tệp gốc (không phát công khai)</label>
<button type="submit" class="bg-[#7e2112] text-white px-4 py-2 rounded-lg">Tải lên</button></form>
<p id="file-upload-status" role="status" aria-live="polite" class="mt-3 text-sm min-h-[1.25rem]"></p>
<button id="clear-audio-preview" type="button" class="mt-3 text-red-700 underline">Gỡ URL âm thanh nghe thử</button>
<p class="text-sm text-gray-600 mt-1">Thao tác gỡ chỉ xóa liên kết nghe thử khỏi hồ sơ. Bản ghi tư liệu và tệp đính kèm không bị xóa. Nếu danh sách còn tệp audio có đường dẫn hỏng, dùng “Xóa tệp” ở dòng tương ứng để gỡ riêng bản ghi đính kèm.</p>
<ul id="file-list" class="mt-4"><li>Lưu hồ sơ trước khi tải tệp.</li></ul></section>
<section class="bg-white rounded-xl shadow-sm p-6 mt-6"><div class="flex items-center justify-between"><h2 class="text-xl font-semibold">Hồ sơ trong MySQL</h2><button id="refresh-archives" type="button" class="underline">Tải lại</button></div>
<div class="admin-table-wrap mt-4"><table class="w-full text-left"><thead class="bg-gray-100"><tr><th class="p-2">Mã</th><th class="p-2">Tên</th><th class="p-2">Trạng thái</th><th class="p-2">Ngày giờ tạo</th><th class="p-2">Thao tác</th></tr></thead><tbody id="admin-archive-list"></tbody></table></div></section><?php adminPageEnd(); ?><script src="../js/api.js?v=20261201"></script><script src="../js/admin-gallery.js?v=20261129-gallery"></script><script src="../js/admin-archives.js?v=20261218-bilingual"></script></body></html>
