<?php
// giaovien/index.php - Trang chủ giảng viên
require_once '../includes/config.php';
$page_title = 'Trang chủ';
require_once '../includes/gv_layout.php';
$db = getDB();
$uid = $_SESSION['user_id'];

// Stats của GV hiện tại
$tong  = $db->prepare("SELECT COUNT(*) FROM cong_trinh WHERE nguoi_dung_id=?"); $tong->execute([$uid]);
$cho   = $db->prepare("SELECT COUNT(*) FROM cong_trinh WHERE nguoi_dung_id=? AND trang_thai='da_gui'"); $cho->execute([$uid]);
$duyet = $db->prepare("SELECT COUNT(*) FROM cong_trinh WHERE nguoi_dung_id=? AND trang_thai='da_duyet'"); $duyet->execute([$uid]);
$stats = [$tong->fetchColumn(), $cho->fetchColumn(), $duyet->fetchColumn()];

// 5 công trình mới nhất
$recent = $db->prepare("SELECT ct.*, nh.ten_nam_hoc FROM cong_trinh ct LEFT JOIN nam_hoc nh ON ct.nam_hoc_id=nh.id WHERE ct.nguoi_dung_id=? ORDER BY ct.created_at DESC LIMIT 5");
$recent->execute([$uid]);
$recent = $recent->fetchAll();

// Năm học đang hoạt động
$namhoc_active = $db->query("SELECT * FROM nam_hoc WHERE trang_thai='dang_thuc_hien' LIMIT 1")->fetch();
?>

<div class="ph">
  <h3>Xin chào, <?= htmlspecialchars($currentUser['ho_ten'] ?? '') ?> 👋</h3>
  <p>Năm học đang hoạt động: <strong><?= htmlspecialchars($namhoc_active['ten_nam_hoc'] ?? 'Chưa thiết lập') ?></strong> · <?= htmlspecialchars($namhoc_active['dot_ke_khai'] ?? '') ?></p>
</div>

<!-- Stats -->
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="stat-mini">
      <div class="ico" style="background:#eff6ff;color:#1d4ed8"><i class="fas fa-copy"></i></div>
      <div><div class="val text-primary"><?= $stats[0] ?></div><div class="lbl">Tổng công trình</div></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-mini">
      <div class="ico" style="background:#fff7ed;color:#c2410c"><i class="fas fa-paper-plane"></i></div>
      <div><div class="val" style="color:#c2410c"><?= $stats[1] ?></div><div class="lbl">Chờ phê duyệt</div></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-mini">
      <div class="ico" style="background:#f0fdf4;color:#16a34a"><i class="fas fa-check-double"></i></div>
      <div><div class="val text-success"><?= $stats[2] ?></div><div class="lbl">Đã phê duyệt</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Recent công trình -->
  <div class="col-lg-8">
    <div class="gv-card">
      <div class="card-head">
        <span class="ct"><i class="fas fa-clock me-2 text-primary"></i>Công trình gần đây</span>
        <a href="danhsachcongtrinh.php" class="btn-gv" style="padding:5px 12px;font-size:.78rem">Xem tất cả</a>
      </div>
      <div class="table-responsive">
        <table class="tbl">
          <thead><tr><th style="width:50%">Tên công trình</th><th>Năm học</th><th>Trạng thái</th><th>Ngày gửi</th></tr></thead>
          <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
              <td><div style="font-weight:600;font-size:.84rem;line-height:1.4"><?= htmlspecialchars(mb_strimwidth($r['ten_cong_trinh'],0,70,'...')) ?></div></td>
              <td class="small text-muted"><?= htmlspecialchars($r['ten_nam_hoc']??'--') ?></td>
              <td><?= statusBadge($r['trang_thai']) ?></td>
              <td class="small text-muted"><?= formatDate($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recent)): ?>
            <tr><td colspan="4" class="text-center py-4 text-muted small">Chưa có công trình nào. <a href="themcongtrinh.php">Thêm ngay →</a></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!-- Quick actions -->
  <div class="col-lg-4">
    <div class="gv-card">
      <div class="card-head"><span class="ct"><i class="fas fa-bolt me-2 text-primary"></i>Thao tác nhanh</span></div>
      <div class="card-bd">
        <a href="themcongtrinh.php" style="display:flex;align-items:center;gap:12px;padding:14px;background:#eff6ff;border-radius:10px;text-decoration:none;margin-bottom:10px;border:1px solid #bfdbfe">
          <div style="width:38px;height:38px;background:#1d4ed8;border-radius:9px;display:flex;align-items:center;justify-content:center;color:white"><i class="fas fa-plus"></i></div>
          <div><div class="fw-bold text-dark" style="font-size:.88rem">Thêm công trình mới</div><div class="small text-muted">Khai báo NCKH mới</div></div>
        </a>
        <a href="danhsachcongtrinh.php" style="display:flex;align-items:center;gap:12px;padding:14px;background:#f0fdf4;border-radius:10px;text-decoration:none;margin-bottom:10px;border:1px solid #bbf7d0">
          <div style="width:38px;height:38px;background:#16a34a;border-radius:9px;display:flex;align-items:center;justify-content:center;color:white"><i class="fas fa-list"></i></div>
          <div><div class="fw-bold text-dark" style="font-size:.88rem">Danh sách công trình</div><div class="small text-muted">Xem & quản lý NCKH</div></div>
        </a>
        <a href="hosocanhan.php" style="display:flex;align-items:center;gap:12px;padding:14px;background:#fdf4ff;border-radius:10px;text-decoration:none;border:1px solid #e9d5ff">
          <div style="width:38px;height:38px;background:#7c3aed;border-radius:9px;display:flex;align-items:center;justify-content:center;color:white"><i class="fas fa-user"></i></div>
          <div><div class="fw-bold text-dark" style="font-size:.88rem">Hồ sơ cá nhân</div><div class="small text-muted">Cập nhật thông tin</div></div>
        </a>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/gv_layout_end.php'; ?>
