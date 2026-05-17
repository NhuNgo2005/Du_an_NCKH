<?php
// admin/thongke.php - Thống kê theo giảng viên/đơn vị
require_once '../includes/config.php';
$page_title = 'Thống kê NCKH theo Đơn vị';
require_once '../includes/admin_layout.php';

$db = getDB();

$filter_year = intval($_GET['year_id'] ?? 0);
$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();

// ---- Thống kê theo giảng viên ----
$sql = "SELECT nd.ho_ten, nd.chuc_vu, dv.ten_don_vi,
        COUNT(ct.id) as tong,
        SUM(ct.trang_thai='da_duyet') as da_duyet,
        SUM(ct.trang_thai='da_gui') as cho_duyet,
        SUM(ct.trang_thai='tu_choi') as tu_choi
        FROM nguoi_dung nd
        LEFT JOIN cong_trinh ct ON ct.nguoi_dung_id = nd.id " . ($filter_year ? "AND ct.nam_hoc_id = $filter_year" : "") . "
        LEFT JOIN don_vi dv ON nd.don_vi_id = dv.id
        WHERE nd.quyen = 'giaovien'
        GROUP BY nd.id
        HAVING tong > 0
        ORDER BY tong DESC";
$gv_stats = $db->query($sql)->fetchAll();

// ---- Thống kê tổng ----
$sql_total = "SELECT COUNT(*) as tong, SUM(trang_thai='da_duyet') as duyet, SUM(trang_thai='da_gui') as cho FROM cong_trinh" . ($filter_year ? " WHERE nam_hoc_id = $filter_year" : "");
$totals = $db->query($sql_total)->fetch();
?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h3><i class="fas fa-chart-bar me-2 text-primary"></i>Thống kê NCKH theo Giảng viên</h3>
    <p>Tổng hợp số lượng công trình nghiên cứu khoa học của từng cá nhân</p>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <form method="GET" class="d-flex gap-2">
      <select name="year_id" class="form-select form-select-sm" style="width:150px">
        <option value="0">Tất cả năm học</option>
        <?php foreach ($nam_hoc_list as $nh): ?>
        <option value="<?= $nh['id'] ?>" <?= $filter_year==$nh['id']?'selected':'' ?>><?= htmlspecialchars($nh['ten_nam_hoc']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-tgu" style="padding:6px 14px">Lọc</button>
    </form>
    <button class="btn-tgu" onclick="exportExcel()" style="padding:6px 14px;background:#16a34a">
      <i class="fas fa-file-excel me-1"></i>Xuất Excel
    </button>
  </div>
</div>

<!-- Summary cards -->
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8"><i class="fas fa-users"></i></div>
      <div><div class="stat-val text-primary"><?= count($gv_stats) ?></div><div class="stat-label">Giảng viên có NCKH</div></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#f0fdf4;color:#16a34a"><i class="fas fa-copy"></i></div>
      <div><div class="stat-val text-success"><?= $totals['tong'] ?></div><div class="stat-label">Tổng công trình</div></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fff7ed;color:#c2410c"><i class="fas fa-percentage"></i></div>
      <div><div class="stat-val" style="color:#c2410c"><?= $totals['tong'] > 0 ? round($totals['duyet']/$totals['tong']*100) : 0 ?>%</div><div class="stat-label">Tỉ lệ phê duyệt</div></div>
    </div>
  </div>
</div>

<!-- Table -->
<div class="admin-card">
  <div class="table-responsive">
    <table class="tbl" id="statsTable">
      <thead>
        <tr>
          <th>Họ và tên GV</th>
          <th>Đơn vị</th>
          <th class="text-center">Tổng CT</th>
          <th class="text-center">Đã duyệt</th>
          <th class="text-center">Chờ duyệt</th>
          <th class="text-center">Từ chối</th>
          <th style="width:20%">Tỉ lệ duyệt</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($gv_stats as $gv):
          $rate = $gv['tong'] > 0 ? round($gv['da_duyet']/$gv['tong']*100) : 0;
        ?>
        <tr>
          <td>
            <div class="fw-bold" style="color:#05578e"><?= htmlspecialchars($gv['ho_ten']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($gv['chuc_vu'] ?? '') ?></div>
          </td>
          <td class="small text-muted"><?= htmlspecialchars($gv['ten_don_vi'] ?? '--') ?></td>
          <td class="text-center fw-bold"><?= $gv['tong'] ?></td>
          <td class="text-center" style="color:#16a34a; font-weight:700"><?= $gv['da_duyet'] ?></td>
          <td class="text-center" style="color:#c2410c; font-weight:700"><?= $gv['cho_duyet'] ?></td>
          <td class="text-center" style="color:#dc2626; font-weight:700"><?= $gv['tu_choi'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="progress flex-grow-1" style="height:8px;border-radius:10px">
                <div class="progress-bar" style="width:<?= $rate ?>%;background:linear-gradient(90deg,#05578e,#00b4d8);border-radius:10px"></div>
              </div>
              <span class="small fw-bold" style="min-width:32px"><?= $rate ?>%</span>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($gv_stats)): ?>
        <tr><td colspan="7" class="text-center py-5 text-muted">Chưa có dữ liệu</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
function exportExcel() {
  const wb = XLSX.utils.book_new();
  const table = document.getElementById('statsTable');
  const ws = XLSX.utils.table_to_sheet(table);
  XLSX.utils.book_append_sheet(wb, ws, 'ThongKe_GV');
  XLSX.writeFile(wb, 'ThongKe_NCKH_GiangVien.xlsx');
}
</script>
JS;
require_once '../includes/admin_layout_end.php'; ?>
