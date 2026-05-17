<?php

$user = requireLogin('admin');
$currentUser = getCurrentUser();

// Active menu detection
$current_file = basename($_SERVER['PHP_SELF']);
function isActive(string $file): string {
    global $current_file;
    return $current_file === $file ? 'active' : '';
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($page_title ?? 'Admin') ?> | TGU SCIENCE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --sidebar-bg: linear-gradient(180deg, #05578e 0%, #033a5f 100%);
      --sidebar-w: 265px;
      --topbar-h: 62px;
      --accent: #00b4d8;
      --primary: #05578e;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; }
    body { display: flex; font-family: 'Be Vietnam Pro', sans-serif; background: #f0f4f8; overflow: hidden; }

    /* SIDEBAR */
    #sidebar {
      width: var(--sidebar-w);
      background: var(--sidebar-bg);
      height: 100vh;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      box-shadow: 4px 0 20px rgba(0,0,0,0.15);
      z-index: 200;
    }
    .sidebar-brand {
      padding: 22px 20px 18px;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      text-align: center;
    }
    .sidebar-brand .brand-name { font-size: 1.15rem; font-weight: 800; color: #fff; letter-spacing: 1px; margin: 0; }
    .sidebar-brand .brand-sub { font-size: 0.65rem; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 1.5px; }
    .sidebar-section { padding: 14px 18px 6px; font-size: 0.65rem; text-transform: uppercase; color: rgba(255,255,255,0.35); letter-spacing: 1.5px; font-weight: 700; }
    .sidebar-nav { list-style: none; padding: 0; margin: 0; }
    .sidebar-nav a {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 22px; color: rgba(255,255,255,0.7);
      text-decoration: none; font-size: 0.88rem; font-weight: 500;
      border-left: 3px solid transparent;
      transition: all 0.2s;
      position: relative;
    }
    .sidebar-nav a i { width: 20px; font-size: 1rem; text-align: center; }
    .sidebar-nav a:hover { background: rgba(255,255,255,0.08); color: #fff; border-left-color: rgba(0,180,216,0.5); }
    .sidebar-nav a.active { background: rgba(255,255,255,0.13); color: #fff; border-left-color: var(--accent); font-weight: 600; }
    .sidebar-footer { margin-top: auto; padding: 16px; border-top: 1px solid rgba(255,255,255,0.1); }
    .sidebar-footer .btn { border-radius: 8px; font-size: 0.82rem; font-weight: 600; }

    /* MAIN */
    #main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

    /* TOPBAR */
    #topbar {
      height: var(--topbar-h);
      background: #fff;
      border-bottom: 1px solid #e2e8f0;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 28px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      flex-shrink: 0;
    }
    .topbar-title { font-size: 1rem; font-weight: 700; color: #1e293b; }
    .admin-profile { display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 6px 14px; border-radius: 50px; transition: background 0.2s; }
    .admin-profile:hover { background: #f0f7ff; }
    .admin-info { text-align: right; }
    .admin-name { display: block; font-size: 0.85rem; font-weight: 700; color: #1e293b; }
    .admin-role { font-size: 0.68rem; color: var(--accent); font-weight: 600; text-transform: uppercase; }
    .admin-avatar { width: 36px; height: 36px; border-radius: 50%; border: 2px solid var(--accent); object-fit: cover; }

    /* CONTENT AREA */
    #content { flex: 1; overflow-y: auto; padding: 24px 28px; }

    /* CARDS */
    .admin-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border: 1px solid #e8edf2; margin-bottom: 20px; }
    .admin-card .card-header-tgu { padding: 16px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; }
    .admin-card .card-header-tgu .card-title { font-size: 0.95rem; font-weight: 700; color: #1e293b; margin: 0; }
    .admin-card .card-body-tgu { padding: 20px 22px; }

    /* PAGE HEADER */
    .page-header { margin-bottom: 22px; }
    .page-header h3 { font-size: 1.4rem; font-weight: 800; color: #1e293b; margin: 0 0 4px; }
    .page-header p { font-size: 0.85rem; color: #64748b; margin: 0; }

    /* STAT CARDS */
    .stat-card { background: #fff; border-radius: 12px; padding: 20px; border: 1px solid #e8edf2; box-shadow: 0 2px 6px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 16px; }
    .stat-icon { width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
    .stat-val { font-size: 1.8rem; font-weight: 800; line-height: 1; }
    .stat-label { font-size: 0.78rem; color: #64748b; font-weight: 500; margin-top: 3px; }

    /* TABLE */
    .tbl { width: 100%; border-collapse: collapse; }
    .tbl thead th { background: #f8fafc; color: #64748b; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; padding: 13px 16px; border-bottom: 2px solid #e2e8f0; }
    .tbl tbody td { padding: 13px 16px; border-bottom: 1px solid #f1f5f9; font-size: 0.87rem; vertical-align: middle; }
    .tbl tbody tr:hover td { background: #fafbfe; }
    .tbl tbody tr:last-child td { border-bottom: none; }

    /* BADGES */
    .badge-st { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    .badge-st.sent { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    .badge-st.approved { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
    .badge-st.rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .badge-admin { background: #1e293b; color: #fff; }
    .badge-gv { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }

    /* BUTTONS */
    .btn-tgu { background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 8px 18px; font-size: 0.85rem; font-weight: 600; font-family: 'Be Vietnam Pro', sans-serif; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
    .btn-tgu:hover { background: #044272; color: #fff; }
    .btn-icon-sm { width: 32px; height: 32px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; background: #fff; color: #475569; cursor: pointer; transition: all 0.2s; font-size: 0.85rem; }
    .btn-icon-sm:hover { background: #f0f7ff; border-color: #93c5fd; color: var(--primary); }
    .btn-icon-sm.danger:hover { background: #fef2f2; border-color: #fca5a5; color: #dc2626; }
    .btn-icon-sm.success:hover { background: #f0fdf4; border-color: #86efac; color: #16a34a; }

    /* TOAST */
    .toast-wrap { position: fixed; bottom: 24px; right: 24px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
    .toast-item { padding: 14px 20px; border-radius: 10px; color: #fff; font-size: 0.87rem; font-weight: 600; box-shadow: 0 8px 20px rgba(0,0,0,0.2); display: flex; align-items: center; gap: 10px; animation: slideIn 0.3s ease; }
    .toast-item.success { background: #16a34a; }
    .toast-item.error { background: #dc2626; }
    .toast-item.info { background: #0369a1; }
    @keyframes slideIn { from { opacity: 0; transform: translateX(50px); } to { opacity: 1; transform: translateX(0); } }

    /* Form controls */
    .form-control, .form-select { border-radius: 8px; border: 1.5px solid #e2e8f0; font-family: 'Be Vietnam Pro', sans-serif; font-size: 0.88rem; }
    .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(5,87,142,0.1); }
    .form-label { font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 7px; }

    /* Modal */
    .modal-content { border-radius: 14px; border: none; }
    .modal-header-tgu { background: linear-gradient(135deg, var(--primary), #0369a1); color: white; border-radius: 14px 14px 0 0; padding: 16px 22px; }
    .modal-header-tgu .btn-close { filter: brightness(0) invert(1); }

    /* Scrollbar */
    #content::-webkit-scrollbar { width: 5px; }
    #content::-webkit-scrollbar-track { background: transparent; }
    #content::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
  </style>
  <?= $extra_head ?? '' ?>
</head>
<body>

<!-- SIDEBAR -->
<nav id="sidebar">
  <div class="sidebar-brand">
    <p class="brand-name">TGU SCIENCE</p>
    <span class="brand-sub">Quản trị hệ thống</span>
  </div>

  <div class="sidebar-section">Cấu hình</div>
  <ul class="sidebar-nav">
    <li><a href="index.php" class="<?= isActive('index.php') ?>"><i class="fas fa-chart-pie"></i> Tổng quan</a></li>
    <li><a href="namhoc.php" class="<?= isActive('namhoc.php') ?>"><i class="fas fa-calendar-check"></i> Năm học & Đợt kê khai</a></li>
  </ul>

  <div class="sidebar-section">Nhân sự & Tài khoản</div>
  <ul class="sidebar-nav">
    <li><a href="taikhoan.php" class="<?= isActive('taikhoan.php') ?>"><i class="fas fa-user-plus"></i> Cấp tài khoản GV</a></li>
    <li><a href="phanquyen.php" class="<?= isActive('phanquyen.php') ?>"><i class="fas fa-user-shield"></i> Phân quyền hệ thống</a></li>
  </ul>

  <div class="sidebar-section">Biểu mẫu & Báo cáo</div>
  <ul class="sidebar-nav">
    <li><a href="duyet_congtrinh.php" class="<?= isActive('duyet_congtrinh.php') ?>"><i class="fas fa-tasks"></i> Phê duyệt công trình</a></li>
    <li><a href="thongke.php" class="<?= isActive('thongke.php') ?>"><i class="fas fa-chart-bar"></i> Thống kê đơn vị</a></li>
    <li><a href="xuatexcel.php" class="<?= isActive('xuatexcel.php') ?>"><i class="fas fa-file-excel"></i> Xuất Excel</a></li>
  </ul>

  <div class="sidebar-section">Tài khoản</div>
  <ul class="sidebar-nav">
    <li><a href="profile.php" class="<?= isActive('profile.php') ?>"><i class="fas fa-user-circle"></i> Đổi mật khẩu</a></li>
  </ul>

  <div class="sidebar-footer">
    <a href="../dangthoat.php" class="btn btn-outline-light w-100 btn-sm py-2">
      <i class="fas fa-sign-out-alt me-1"></i> Thoát hệ thống
    </a>
  </div>
</nav>

<!-- MAIN -->
<div id="main">
  <header id="topbar">
    <span class="topbar-title"><?= htmlspecialchars($page_title ?? '') ?></span>
    <a href="profile.php" class="admin-profile text-decoration-none">
      <div class="admin-info">
        <span class="admin-name"><?= htmlspecialchars($currentUser['ho_ten'] ?? '') ?></span>
        <span class="admin-role">Quản trị viên</span>
      </div>
      <img src="<?= $currentUser['avatar'] ? htmlspecialchars($currentUser['avatar']) : 'https://ui-avatars.com/api/?name='.urlencode($currentUser['ho_ten'] ?? 'A').'&background=05578e&color=fff' ?>"
           alt="Avatar" class="admin-avatar"/>
      <i class="fas fa-angle-down text-muted" style="font-size:.75rem"></i>
    </a>
  </header>

  <div id="content">

