(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', async () => {
    const result = await HeritageAPI.apiGet('/thong-ke/');
    const target = document.getElementById('admin-metrics');
    if (!result.success || !result.data) { target.textContent = result.error || 'Không thể tải thống kê.'; return; }
    const data = result.data;
    const metrics = [
      ['Dân tộc trong CSDL', data.tong_dan_toc], ['Tư liệu', data.tong_tu_lieu],
      ['Đã xuất bản', data.tu_lieu_xuat_ban], ['Chờ duyệt', data.tu_lieu_cho_duyet],
      ['Tài khoản chờ duyệt', data.nguoi_dung_pending], ['Tệp đính kèm', data.tong_tep_dinh_kem]
    ];
    target.innerHTML = metrics.map(([label, value]) => `<div class="bg-white rounded-xl shadow-sm p-5"><p class="text-gray-600">${label}</p><strong class="text-3xl text-[#7e2112]">${Number(value) || 0}</strong></div>`).join('');
  });
})();
