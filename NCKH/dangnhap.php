<?php
// dangnhap.php - Trang đăng nhập + xử lý login
require_once __DIR__ . '/includes/config.php';

// Nếu đã đăng nhập thì redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['quyen'] === 'admin') {
        header('Location: admin/index.php'); exit;
    } else {
        header('Location: giaovien/index.php'); exit;
    }
}

$error = '';

// ---- Xử lý POST đăng nhập ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_dang_nhap = trim($_POST['username'] ?? '');
    $mat_khau      = trim($_POST['password'] ?? '');

    if (!$ten_dang_nhap || !$mat_khau) {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1");
        $stmt->execute([$ten_dang_nhap]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Tên đăng nhập không tồn tại trong hệ thống.';
        } elseif ($user['trang_thai'] === 'locked') {
            $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
        } elseif (md5($mat_khau) !== $user['mat_khau']) {
            $error = 'Mật khẩu không chính xác.';
        } else {
            // Đăng nhập thành công
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['ho_ten']   = $user['ho_ten'];
            $_SESSION['quyen']    = $user['quyen'];
            $_SESSION['don_vi_id']= $user['don_vi_id'];

            // Cập nhật lần cuối đăng nhập
            $db->prepare("UPDATE nguoi_dung SET lan_cuoi_dang_nhap = NOW() WHERE id = ?")
               ->execute([$user['id']]);

            if ($user['quyen'] === 'admin') {
                header('Location: admin/index.php'); exit;
            } else {
                header('Location: giaovien/index.php'); exit;
            }
        }
    }
}

// ---- Xử lý đổi mật khẩu (AJAX) ----
if (isset($_POST['action']) && $_POST['action'] === 'doi_mat_khau') {
    header('Content-Type: application/json');
    $username = trim($_POST['username'] ?? '');
    $old_pass = trim($_POST['old_pass'] ?? '');
    $new_pass = trim($_POST['new_pass'] ?? '');
    $confirm  = trim($_POST['confirm_pass'] ?? '');

    if (!$username || !$old_pass || !$new_pass || !$confirm) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin.']);
        exit;
    }
    if ($new_pass !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp.']);
        exit;
    }
    if (strlen($new_pass) < 6) {
        echo json_encode(['success' => false, 'message' => 'Mật khẩu mới phải có ít nhất 6 ký tự.']);
        exit;
    }
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || md5($old_pass) !== $user['mat_khau']) {
        echo json_encode(['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu cũ không đúng.']);
        exit;
    }
    $db->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?")
       ->execute([md5($new_pass), $user['id']]);
    echo json_encode(['success' => true, 'message' => 'Đổi mật khẩu thành công!']);
    exit;
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <title>Đăng nhập | NCKH TGU</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <style>
    :root {
      --primary: #05578e;
      --blue: #05578e;
      --success: #28a745;
      --banner-height: 90px;
    }
    body {
      margin: 0;
      height: 100vh;
      display: flex;
      flex-direction: column;
      background: url("img/nen.jpg") no-repeat center center fixed;
      background-size: cover;
      overflow: hidden;
      font-family: "Segoe UI", sans-serif;
    }
    /* BANNER */
    .tgu-banner {
      width: 100%;
      height: var(--banner-height);
      background-color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 20px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.2);
      position: fixed;
      top: 0;
      z-index: 1000;
    }
    .logo-banner { height: 70px; margin-right: 30px; }
    .banner-text-top { font-size: 1.5rem; font-weight: bold; color: white; margin-bottom: 0; }
    .banner-text-bottom { font-size: 0.85rem; color: rgba(255,255,255,0.9); text-transform: uppercase; margin-bottom: 0; }

    /* MAIN CONTENT */
    .main-content {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding-top: var(--banner-height);
    }
    .login-container {
      display: flex;
      width: 900px;
      height: 500px;
    }
    .login-info {
      flex: 0.7;
      background:
        linear-gradient(rgba(255,255,255,0.9), rgba(240,245,250,0.9)),
        url("img/nen.jpg") no-repeat center;
      background-size: cover;
      color: var(--blue);
      display: flex;
      justify-content: center;
      align-items: center;
      text-align: center;
      padding: 40px;
      border-radius: 20px 0 0 20px;
    }
    .logo-circle { width: 220px; height: auto; margin-bottom: 20px; }
    .login-form {
      flex: 1.3;
      padding: 40px 50px;
      background: #ffffff;
      border-radius: 0 20px 20px 0;
      box-shadow: 15px 20px 50px rgba(0,0,0,0.2);
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .input-group { border-radius: 10px; overflow: hidden; border: 1px solid #dee2e6; }
    .form-control { border: none; height: 45px; font-size: 15px; }
    .btn-login, .btn-update {
      background: linear-gradient(135deg, #05578e, #3949ab);
      border: none;
      border-radius: 10px;
      height: 45px;
      color: white;
      font-weight: bold;
    }
    .btn-login:hover { opacity: 0.92; }
    /* error */
    .error-msg { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; border-radius:8px; padding:10px 14px; font-size:.85rem; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
    /* eye toggle */
    .pass-wrap { position: relative; }
    .pass-wrap .form-control { padding-right: 42px; }
    .toggle-pass { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:#aaa; cursor:pointer; padding:0; z-index:5; }
    .toggle-pass:hover { color: var(--primary); }
    /* MODAL STYLE */
    .modal-content { border-radius: 15px; border: none; }
    .modal-header { background-color: var(--primary); color: white; border-radius: 15px 15px 0 0; }
    .btn-close { filter: brightness(0) invert(1); }
    /* SUCCESS POPUP ICON */
    .success-icon { font-size: 4rem; color: var(--success); margin-bottom: 15px; }
  </style>
</head>
<body>
  <header class="tgu-banner">
    <img src="img/Logo_trường_Đại_học_Tiền_Giang.png" alt="TGU Logo" class="logo-banner" onerror="this.style.display='none'"/>
    <div class="banner-content text-center">
      <p class="banner-text-top">TRƯỜNG ĐẠI HỌC TIỀN GIANG</p>
      <p class="banner-text-bottom">HỆ THỐNG QUẢN LÝ NGHIÊN CỨU KHOA HỌC</p>
    </div>
  </header>

  <main class="main-content">
    <div class="login-container">
      <!-- Left panel -->
      <div class="login-info">
        <div>
          <img src="img/anh2.jpg" class="logo-circle" alt="Logo TGU"
               onerror="this.src='https://ui-avatars.com/api/?name=TGU&background=05578e&color=fff&size=200'"/>
          <h5 class="fw-bold mb-1">TIEN GIANG UNIVERSITY</h5>
          <p class="small text-uppercase mb-0" style="opacity:.8">Scientific Research System</p>
        </div>
      </div>

      <!-- Right: Form -->
      <div class="login-form">
        <div class="text-center mb-4">
          <h4 class="fw-bold" style="color:var(--blue)">Đăng nhập hệ thống</h4>
          <div class="mt-2" style="height:3px;width:50px;background:var(--blue);margin:0 auto;"></div>
        </div>

        <?php if ($error): ?>
        <div class="error-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="mb-3">
            <label class="small fw-bold text-muted mb-1">Tên đăng nhập</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-user"></i></span>
              <input type="text" name="username" class="form-control"
                     placeholder="Tên đăng nhập..."
                     value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username"/>
            </div>
          </div>
          <div class="mb-4">
            <label class="small fw-bold text-muted mb-1">Mật khẩu</label>
            <div class="input-group pass-wrap">
              <span class="input-group-text"><i class="fas fa-lock"></i></span>
              <input type="password" id="passField" name="password" class="form-control"
                     placeholder="Mật khẩu..." autocomplete="current-password"/>
              <button type="button" class="toggle-pass" onclick="togglePass()">
                <i class="fas fa-eye" id="eyeIcon"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-login w-100">
            <i class="fas fa-sign-in-alt me-2"></i>ĐĂNG NHẬP
          </button>
        </form>

        <div class="text-center mt-3">
          <a href="#" class="text-decoration-none small fw-bold" style="color:var(--primary)"
             data-bs-toggle="modal" data-bs-target="#changePassModal">
            <i class="fas fa-key me-1"></i> Đổi mật khẩu
          </a>
        </div>
      </div>
    </div>
  </main>

  <!-- Modal đổi mật khẩu -->
  <div class="modal fade" id="changePassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">
            <i class="fas fa-shield-alt me-2"></i>Đổi mật khẩu
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div id="changePassAlert"></div>
          <div class="mb-3">
            <label class="form-label fw-bold small">Tên đăng nhập</label>
            <input type="text" class="form-control" id="cp-username" placeholder="Nhập tên đăng nhập"/>
          </div>
          <div class="mb-3">
            <label class="form-label fw-bold small">Mật khẩu hiện tại</label>
            <input type="password" class="form-control" id="cp-old" placeholder="Nhập mật khẩu cũ"/>
          </div>
          <div class="mb-3">
            <label class="form-label fw-bold small">Mật khẩu mới</label>
            <input type="password" class="form-control" id="cp-new" placeholder="Tối thiểu 6 ký tự"/>
          </div>
          <div class="mb-3">
            <label class="form-label fw-bold small">Xác nhận mật khẩu mới</label>
            <input type="password" class="form-control" id="cp-confirm" placeholder="Nhập lại mật khẩu mới"/>
          </div>
          <button type="button" class="btn btn-update w-100" onclick="submitChangePass()">
            <i class="fas fa-save me-1"></i> CẬP NHẬT MẬT KHẨU
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal thành công -->
  <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content text-center">
        <div class="modal-body p-4">
          <div class="success-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <h5 class="fw-bold">Thành công!</h5>
          <p class="text-muted small">Mật khẩu của bạn đã được thay đổi.</p>
          <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">OK</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
  function togglePass() {
    const f = document.getElementById('passField');
    const i = document.getElementById('eyeIcon');
    if (f.type === 'password') { f.type = 'text'; i.className = 'fas fa-eye-slash'; }
    else { f.type = 'password'; i.className = 'fas fa-eye'; }
  }
  async function submitChangePass() {
    const body = new FormData();
    body.append('action', 'doi_mat_khau');
    body.append('username', document.getElementById('cp-username').value);
    body.append('old_pass', document.getElementById('cp-old').value);
    body.append('new_pass', document.getElementById('cp-new').value);
    body.append('confirm_pass', document.getElementById('cp-confirm').value);

    const res = await fetch('dangnhap.php', { method: 'POST', body });
    const data = await res.json();
    const el = document.getElementById('changePassAlert');
    if (data.success) {
      el.innerHTML = `<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>${data.message}</div>`;
      setTimeout(() => {
        bootstrap.Modal.getInstance(document.getElementById('changePassModal')).hide();
        const successModal = new bootstrap.Modal(document.getElementById('successModal'));
        successModal.show();
      }, 1500);
    } else {
      el.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i>${data.message}</div>`;
    }
  }
  </script>
</body>
</html>