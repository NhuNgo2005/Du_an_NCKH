<?php
// admin/index.php - Tổng quan
require_once '../includes/config.php';
$page_title = 'Tổng quan hệ thống';
require_once '../includes/admin_layout.php';

$db = getDB();

// ---- Thống kê tổng quan ----
$stats = [];
$stats['tong_congtrinh'] = $db->query("SELECT COUNT(*) FROM cong_trinh")->fetchColumn();
$stats['cho_duyet']      = $db->query("SELECT COUNT(*) FROM cong_trinh WHERE trang_thai='da_gui'")->fetchColumn();
$stats['da_duyet']       = $db->query("SELECT COUNT(*) FROM cong_trinh WHERE trang_thai='da_duyet'")->fetchColumn();
$stats['tu_choi']        = $db->query("SELECT COUNT(*) FROM cong_trinh WHERE trang_thai='tu_choi'")->fetchColumn();
$stats['tong_giaovien']  = $db->query("SELECT COUNT(*) FROM nguoi_dung WHERE quyen='giaovien'")->fetchColumn();
$stats['gv_active']      = $db->query("SELECT COUNT(*) FROM nguoi_dung WHERE quyen='giaovien' AND trang_thai='active'")->fetchColumn();
$stats['tong_donvi']     = $db->query("SELECT COUNT(*) FROM don_vi")->fetchColumn();
$stats['nam_hoc_hientai']= $db->query("SELECT ten_nam_hoc FROM nam_hoc WHERE trang_thai='dang_thuc_hien' LIMIT 1")->fetchColumn() ?: 'Chưa thiết lập';

// ---- Công trình mới nhất ----
$recent = $db->query("
    SELECT ct.*, nd.ho_ten, nd.chuc_vu, dv.ten_don_vi
    FROM cong_trinh ct
    JOIN nguoi_dung nd ON ct.nguoi_dung_id = nd.id
    LEFT JOIN don_vi dv ON nd.don_vi_id = dv.id
    ORDER BY ct.created_at DESC
    LIMIT 5
")->fetchAll();

// ---- Thống kê theo đơn vị ----
$donvi_stats = $db->query("
    SELECT dv.ten_don_vi, COUNT(ct.id) as tong,
           SUM(ct.trang_thai='da_duyet') as duyet,
           SUM(ct.trang_thai='da_gui') as cho
    FROM don_vi dv
    LEFT JOIN nguoi_dung nd ON nd.don_vi_id = dv.id
    LEFT JOIN cong_trinh ct ON ct.nguoi_dung_id = nd.id
    GROUP BY dv.id
    HAVING tong > 0
    ORDER BY tong DESC
    LIMIT 5
")->fetchAll();

// ---- Thống kê theo loại công trình ----
$loai_stats = $db->query("
    SELECT loai_san_pham, COUNT(*) as tong FROM cong_trinh
    WHERE loai_san_pham IS NOT NULL AND loai_san_pham != ''
    GROUP BY loai_san_pham ORDER BY tong DESC LIMIT 5
")->fetchAll();

$ty_le = $stats['tong_congtrinh'] > 0 ? round($stats['da_duyet']/$stats['tong_congtrinh']*100) : 0;
?>

<div class="page-header">
  <h3><i class="fas fa-chart-pie me-2 text-primary"></i>Tổng quan hệ thống</h3>
  <p>Năm học đang hoạt động: <strong><?= htmlspecialchars($stats['nam_hoc_hientai']) ?></strong> · Cập nhật lúc <?= date('H:i d/m/Y') ?></p>
</div>

<!-- STAT CARDS ROW 1 -->
<div class="row g-3 mb-3">
  <div class="col-xl-3 col-md-6">
    <div class="stat-card">
      <div class="stat-icon" style="background:#eff6ff; color:#1d4ed8"><i class="fas fa-copy"></i></div>
      <div>
        <div class="stat-val text-primary"><?= $stats['tong_congtrinh'] ?></div>
        <div class="stat-label">Tổng công trình</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fff7ed; color:#c2410c"><i class="fas fa-paper-plane"></i></div>
      <div>
        <div class="stat-val" style="color:#c2410c"><?= $stats['cho_duyet'] ?></div>
        <div class="stat-label">Chờ phê duyệt</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="stat-card">
      <div class="stat-icon" style="background:#f0fdf4; color:#16a34a"><i class="fas fa-check-double"></i></div>
      <div>
        <div class="stat-val" style="color:#16a34a"><?= $stats['da_duyet'] ?></div>
        <div class="stat-label">Đã phê duyệt</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="stat-card">
      <div class="stat-icon" style="background:#f0f9ff; color:#0369a1"><i class="fas fa-users"></i></div>
      <div>
        <div class="stat-val" style="color:#0369a1"><?= $stats['tong_giaovien'] ?></div>
        <div class="stat-label">Giảng viên</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <!-- Tỉ lệ hoàn thành -->
  <div class="col-xl-4">
    <div class="admin-card h-100">
      <div class="card-body-tgu text-center" style="padding: 30px">
        <p class="text-muted small mb-3 fw-bold text-uppercase">Tỉ lệ phê duyệt</p>
        <div style="position:relative; width:130px; height:130px; margin:0 auto 16px">
          <svg viewBox="0 0 36 36" style="width:130px;height:130px;transform:rotate(-90deg)">
            <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e2e8f0" stroke-width="2.5"/>
            <circle cx="18" cy="18" r="15.9" fill="none" stroke="#16a34a" stroke-width="2.5"
              stroke-dasharray="<?= $ty_le ?> 100" stroke-linecap="round"/>
          </svg>
          <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:800;color:#16a34a"><?= $ty_le ?>%</div>
        </div>
        <div class="d-flex justify-content-center gap-4 small text-muted">
          <div><span class="fw-bold text-success"><?= $stats['da_duyet'] ?></span> Duyệt</div>
          <div><span class="fw-bold text-warning"><?= $stats['cho_duyet'] ?></span> Chờ</div>
          <div><span class="fw-bold text-danger"><?= $stats['tu_choi'] ?></span> Từ chối</div>
        </div>
      </div>
    </div>
  </div>
  <!-- Thống kê đơn vị -->
  <div class="col-xl-4">
    <div class="admin-card h-100">
      <div class="card-header-tgu"><span class="card-title"><i class="fas fa-building me-2 text-primary"></i>Theo đơn vị</span></div>
      <div class="card-body-tgu">
        <?php foreach ($donvi_stats as $ds): 
          $pct = $ds['tong'] > 0 ? round($ds['duyet']/$ds['tong']*100) : 0;
        ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <span class="fw-600 text-truncate" style="max-width:160px"><?= htmlspecialchars($ds['ten_don_vi']) ?></span>
            <span class="text-muted"><?= $ds['tong'] ?> CT · <?= $pct ?>%</span>
          </div>
          <div class="progress" style="height:7px; border-radius:10px;">
            <div class="progress-bar" style="width:<?= $pct ?>%; background:linear-gradient(90deg,#05578e,#00b4d8); border-radius:10px;"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($donvi_stats)): ?>
          <p class="text-muted text-center small pt-3">Chưa có dữ liệu</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Truy cập nhanh -->
  <div class="col-xl-4">
    <div class="admin-card h-100">
      <div class="card-header-tgu"><span class="card-title"><i class="fas fa-rocket me-2 text-primary"></i>Truy cập nhanh</span></div>
      <div class="card-body-tgu">
        <a href="duyet_congtrinh.php" class="d-flex align-items-center gap-12 p-3 rounded-10 mb-2 text-decoration-none" style="background:#fff7ed; border:1px solid #fed7aa; border-radius:10px; gap:12px;">
          <div style="width:40px;height:40px;background:#c2410c;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white">
            <i class="fas fa-tasks"></i>
          </div>
          <div>
            <div class="fw-bold text-dark" style="font-size:.9rem">Phê duyệt công trình</div>
            <div class="small text-muted"><?= $stats['cho_duyet'] ?> đang chờ xử lý</div>
          </div>
          <i class="fas fa-chevron-right ms-auto text-muted small"></i>
        </a>
        <a href="taikhoan.php" class="d-flex align-items-center gap-12 p-3 rounded-10 mb-2 text-decoration-none" style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; gap:12px;">
          <div style="width:40px;height:40px;background:#1d4ed8;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white">
            <i class="fas fa-user-plus"></i>
          </div>
          <div>
            <div class="fw-bold text-dark" style="font-size:.9rem">Cấp tài khoản GV</div>
            <div class="small text-muted"><?= $stats['gv_active'] ?>/<?= $stats['tong_giaovien'] ?> đang hoạt động</div>
          </div>
          <i class="fas fa-chevron-right ms-auto text-muted small"></i>
        </a>
        <a href="thongke.php" class="d-flex align-items-center gap-12 p-3 rounded-10 text-decoration-none" style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; gap:12px;">
          <div style="width:40px;height:40px;background:#16a34a;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white">
            <i class="fas fa-chart-bar"></i>
          </div>
          <div>
            <div class="fw-bold text-dark" style="font-size:.9rem">Thống kê đơn vị</div>
            <div class="small text-muted">Xuất báo cáo Excel</div>
          </div>
          <i class="fas fa-chevron-right ms-auto text-muted small"></i>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Công trình mới nhất -->
<div class="admin-card">
  <div class="card-header-tgu">
    <span class="card-title"><i class="fas fa-clock me-2 text-primary"></i>Công trình nộp gần đây</span>
    <a href="duyet_congtrinh.php" class="btn-tgu" style="padding:6px 14px; font-size:.8rem">Xem tất cả</a>
  </div>
  <div class="table-responsive">
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:38%">Tên công trình</th>
          <th>Giảng viên</th>
          <th>Loại</th>
          <th>Trạng thái</th>
          <th>Ngày nộp</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
        <tr>
          <td>
            <div class="fw-600 text-truncate" style="max-width:280px; font-weight:600" title="<?= htmlspecialchars($r['ten_cong_trinh']) ?>">
              <?= htmlspecialchars(mb_strimwidth($r['ten_cong_trinh'], 0, 70, '...')) ?>
            </div>
          </td>
          <td>
            <div class="fw-600" style="font-weight:600"><?= htmlspecialchars($r['ho_ten']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($r['ten_don_vi'] ?? '') ?></div>
          </td>
          <td><span class="small text-muted"><?= htmlspecialchars($r['loai_san_pham'] ?? '--') ?></span></td>
          <td><?= statusBadge($r['trang_thai']) ?></td>
          <td class="text-muted small"><?= formatDate($r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recent)): ?>
        <tr><td colspan="5" class="text-center py-5 text-muted">Chưa có công trình nào</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once '../includes/admin_layout_end.php'; ?>
