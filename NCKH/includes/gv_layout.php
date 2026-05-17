<?php
// includes/gv_layout.php - Layout chung cho trang Giảng viên
$user = requireLogin('giaovien');
$currentUser = getCurrentUser();
$current_file = basename($_SERVER['PHP_SELF']);
function isActiveGV(string $file): string {
    global $current_file;
    return $current_file === $file ? 'active' : '';
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($page_title ?? 'NCKH') ?> | TGU</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --sidebar-w: 278px;
      --topbar-h: 60px;
      --primary: #05578e;
      --accent: #00b4d8;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; }
    body { display: flex; font-family: 'Be Vietnam Pro', sans-serif; background: #f0f4f8; overflow: hidden; }

    /* SIDEBAR */
    #sidebar {
      width: var(--sidebar-w);
      background: linear-gradient(180deg, #05578e 0%, #033a5f 100%);
      height: 100vh;
      display: flex; flex-direction: column;
      flex-shrink: 0;
      box-shadow: 4px 0 20px rgba(0,0,0,0.15);
      z-index: 200;
      transition: width 0.3s;
    }
    .sb-header { padding: 0 0 0; }
    .sb-user-card {
      padding: 20px;
      background: rgba(0,0,0,0.15);
      text-align: center;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .sb-avatar { width: 60px; height: 60px; border-radius: 50%; border: 3px solid rgba(0,180,216,0.6); object-fit: cover; margin-bottom: 10px; }
    .sb-name { font-size: .88rem; font-weight: 700; color: #fff; margin: 0; }
    .sb-role { font-size: .68rem; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 1px; }
    .sb-section { padding: 14px 18px 5px; font-size: .62rem; text-transform: uppercase; color: rgba(255,255,255,0.35); letter-spacing: 1.5px; font-weight: 700; }
    .sb-nav { list-style: none; padding: 0; margin: 0; }
    .sb-nav a {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 22px; color: rgba(255,255,255,0.72);
      text-decoration: none; font-size: .87rem; font-weight: 500;
      border-left: 3px solid transparent; transition: all 0.2s;
    }
    .sb-nav a i { width: 20px; text-align: center; font-size: .95rem; }
    .sb-nav a:hover { background: rgba(255,255,255,0.09); color: #fff; border-left-color: rgba(0,180,216,.5); }
    .sb-nav a.active { background: rgba(255,255,255,0.14); color: #fff; border-left-color: var(--accent); font-weight: 700; }
    .sb-footer { margin-top: auto; padding: 16px; border-top: 1px solid rgba(255,255,255,.1); }

    /* MAIN */
    #main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    #topbar {
      height: var(--topbar-h); background: #fff; border-bottom: 1px solid #e2e8f0;
      display: flex; align-items: center; padding: 0 24px;
      box-shadow: 0 2px 8px rgba(0,0,0,.04); flex-shrink: 0;
    }
    .topbar-title { font-size: .98rem; font-weight: 700; color: #1e293b; flex: 1; }
    #content { flex: 1; overflow-y: auto; padding: 22px 26px; }

    /* CARDS */
    .gv-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: 1px solid #e8edf2; margin-bottom: 18px; overflow: hidden; }
    .gv-card .card-head { padding: 14px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; }
    .gv-card .card-head .ct { font-size: .93rem; font-weight: 700; color: #1e293b; margin: 0; }
    .gv-card .card-bd { padding: 18px 20px; }

    /* STAT */
    .stat-mini { background: #fff; border-radius: 11px; padding: 18px; border: 1px solid #e8edf2; box-shadow: 0 1px 5px rgba(0,0,0,.04); display: flex; align-items: center; gap: 14px; }
    .stat-mini .ico { width: 46px; height: 46px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .stat-mini .val { font-size: 1.55rem; font-weight: 800; line-height: 1; }
    .stat-mini .lbl { font-size: .75rem; color: #64748b; margin-top: 3px; font-weight: 500; }

    /* TABLE */
    .tbl { width: 100%; border-collapse: collapse; }
    .tbl thead th { background: #f8fafc; color: #64748b; font-size: .71rem; text-transform: uppercase; letter-spacing: .5px; font-weight: 700; padding: 12px 15px; border-bottom: 2px solid #e2e8f0; }
    .tbl tbody td { padding: 12px 15px; border-bottom: 1px solid #f1f5f9; font-size: .86rem; vertical-align: middle; }
    .tbl tbody tr:last-child td { border-bottom: none; }
    .tbl tbody tr:hover td { background: #fafbfe; }

    /* BADGES */
    .badge-st { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: .73rem; font-weight: 600; }
    .badge-st.sent { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    .badge-st.approved { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
    .badge-st.rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

    /* Buttons */
    .btn-gv { background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 8px 18px; font-size: .84rem; font-weight: 600; cursor: pointer; transition: all .2s; display: inline-flex; align-items: center; gap: 6px; font-family: 'Be Vietnam Pro', sans-serif; }
    .btn-gv:hover { background: #044272; color: #fff; }
    .btn-icon-sm { width: 30px; height: 30px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; background: #fff; color: #475569; cursor: pointer; transition: all .2s; font-size: .82rem; }
    .btn-icon-sm:hover { background: #f0f7ff; color: var(--primary); }
    .btn-icon-sm.danger:hover { background: #fef2f2; color: #dc2626; }

    /* FORM */
    .form-control, .form-select { border-radius: 8px; border: 1.5px solid #e2e8f0; font-family: 'Be Vietnam Pro', sans-serif; font-size: .87rem; }
    .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(5,87,142,.1); }
    .form-label { font-size: .77rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .3px; margin-bottom: 6px; }

    /* MODAL */
    .modal-content { border-radius: 14px; border: none; }
    .modal-hd-gv { background: linear-gradient(135deg, var(--primary), #0369a1); color: white; border-radius: 14px 14px 0 0; padding: 15px 20px; }
    .modal-hd-gv .btn-close { filter: brightness(0) invert(1); }

    /* PAGE HEADER */
    .ph { margin-bottom: 20px; }
    .ph h3 { font-size: 1.35rem; font-weight: 800; color: #1e293b; margin: 0 0 4px; }
    .ph p { font-size: .83rem; color: #64748b; margin: 0; }

    /* Toast */
    .toast-wrap { position: fixed; bottom: 22px; right: 22px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
    .toast-item { padding: 12px 18px; border-radius: 9px; color: #fff; font-size: .84rem; font-weight: 600; box-shadow: 0 6px 18px rgba(0,0,0,.2); display: flex; align-items: center; gap: 9px; animation: slideIn .3s ease; }
    .toast-item.success { background: #16a34a; }
    .toast-item.error { background: #dc2626; }
    @keyframes slideIn { from { opacity:0; transform:translateX(50px); } to { opacity:1; transform:translateX(0); } }

    #content::-webkit-scrollbar { width: 5px; }
    #content::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
  </style>
  <?= $extra_head ?? '' ?>
</head>
<body>

<!-- SIDEBAR -->
<nav id="sidebar">
  <div class="sb-user-card">
    <img src="<?= $currentUser['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($currentUser['ho_ten'] ?? 'GV').'&background=05578e&color=fff&size=60' ?>"
         class="sb-avatar" alt="Avatar" id="sidebarAvatar"/>
    <p class="sb-name"><?= htmlspecialchars($currentUser['ho_ten'] ?? '') ?></p>
    <span class="sb-role"><?= htmlspecialchars($currentUser['chuc_vu'] ?? 'Giảng viên') ?></span>
  </div>

  <div class="sb-section">Nghiên cứu khoa học</div>
  <ul class="sb-nav">
    <li><a href="index.php" class="<?= isActiveGV('index.php') ?>"><i class="fas fa-home"></i>Trang chủ</a></li>
    <li><a href="danhsachcongtrinh.php" class="<?= isActiveGV('danhsachcongtrinh.php') ?>"><i class="fas fa-layer-group"></i>Danh sách công trình</a></li>
    <li><a href="themcongtrinh.php" class="<?= isActiveGV('themcongtrinh.php') ?>"><i class="fas fa-plus-square"></i>Thêm công trình</a></li>
    <li><a href="tonghop.php" class="<?= isActiveGV('tonghop.php') ?>"><i class="fas fa-chart-pie"></i>Tổng kết & Xuất Excel</a></li>
  </ul>

  <div class="sb-section">Tài khoản</div>
  <ul class="sb-nav">
    <li><a href="hosocanhan.php" class="<?= isActiveGV('hosocanhan.php') ?>"><i class="fas fa-user-circle"></i>Hồ sơ cá nhân</a></li>
  </ul>

  <div class="sb-footer">
    <button class="btn btn-outline-light w-100 btn-sm py-2" data-bs-toggle="modal" data-bs-target="#logoutModal">
      <i class="fas fa-sign-out-alt me-1"></i>Đăng xuất
    </button>
  </div>
</nav>

<!-- MAIN -->
<div id="main">
  <header id="topbar">
    <span class="topbar-title"><?= htmlspecialchars($page_title ?? '') ?></span>
    <span class="text-muted small me-3">Xin chào, <strong><?= htmlspecialchars($currentUser['ho_ten'] ?? '') ?></strong></span>
    <img src="<?= $currentUser['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($currentUser['ho_ten'] ?? 'GV').'&background=05578e&color=fff&size=35' ?>"
         class="rounded-circle" style="width:34px;height:34px;object-fit:cover;border:2px solid #00b4d8" alt=""/>
  </header>

  <div id="content">

<!-- Modal đăng xuất -->
<div class="modal fade" id="logoutModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px">
      <div class="modal-body text-center p-4">
        <i class="fas fa-sign-out-alt fa-3x text-danger mb-3"></i>
        <h5 class="fw-bold">Đăng xuất?</h5>
        <p class="text-muted">Bạn có chắc chắn muốn thoát hệ thống?</p>
        <div class="d-flex gap-2 justify-content-center mt-3">
          <button class="btn btn-light px-4" data-bs-dismiss="modal">Hủy</button>
          <a href="../dangthoat.php" class="btn btn-danger px-4">Đăng xuất</a>
        </div>
      </div>
    </div>
  </div>
</div>
