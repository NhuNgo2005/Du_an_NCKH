<?php
// admin/profile.php
require_once '../includes/config.php';
$page_title = 'Hồ sơ cá nhân';
require_once '../includes/admin_layout.php';
$db = getDB();
$me = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_info') {
        $ho_ten = clean($_POST['ho_ten'] ?? '');
        $email  = clean($_POST['email'] ?? '');
        $sdt    = clean($_POST['so_dien_thoai'] ?? '');
        $ghi_chu= clean($_POST['ghi_chu'] ?? '');
        if (!$ho_ten) jsonResponse(false, 'Họ tên không được trống.');
        $db->prepare("UPDATE nguoi_dung SET ho_ten=?,email=?,so_dien_thoai=?,ghi_chu=? WHERE id=?")
           ->execute([$ho_ten, $email, $sdt, $ghi_chu, $_SESSION['user_id']]);
        $_SESSION['ho_ten'] = $ho_ten;
        jsonResponse(true, 'Cập nhật hồ sơ thành công!');
    }
    if ($action === 'change_pass') {
        $old = $_POST['old_pass'] ?? '';
        $new = $_POST['new_pass'] ?? '';
        $cf  = $_POST['confirm_pass'] ?? '';
        if (md5($old) !== $me['mat_khau']) jsonResponse(false, 'Mật khẩu cũ không đúng.');
        if (strlen($new) < 6) jsonResponse(false, 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        if ($new !== $cf) jsonResponse(false, 'Mật khẩu xác nhận không khớp.');
        $db->prepare("UPDATE nguoi_dung SET mat_khau=MD5(?) WHERE id=?")->execute([$new, $_SESSION['user_id']]);
        jsonResponse(true, 'Đổi mật khẩu thành công!');
    }
}
$donvi_list = $db->query("SELECT * FROM don_vi")->fetchAll();
?>
<div class="page-header"><h3><i class="fas fa-user-circle me-2 text-primary"></i>Hồ sơ cá nhân</h3></div>

<div class="row g-3">
  <div class="col-lg-3">
    <div class="admin-card text-center" style="padding:28px">
      <img src="<?= $me['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($me['ho_ten']).'&background=05578e&color=fff&size=150' ?>"
           style="width:110px;height:110px;border-radius:50%;border:3px solid #00b4d8;object-fit:cover;margin-bottom:14px" alt="Avatar"/>
      <h6 class="fw-bold mb-1"><?= htmlspecialchars($me['ho_ten']) ?></h6>
      <p class="text-muted small mb-2"><?= htmlspecialchars($me['ten_don_vi'] ?? '') ?></p>
      <span class="badge bg-dark">Quản trị viên</span>
      <hr/>
      <div class="text-start small">
        <p class="text-muted mb-1">Email:</p><p class="fw-bold"><?= htmlspecialchars($me['email'] ?? '--') ?></p>
        <p class="text-muted mb-1">Điện thoại:</p><p class="fw-bold"><?= htmlspecialchars($me['so_dien_thoai'] ?? '--') ?></p>
        <p class="text-muted mb-1">Ngày tham gia:</p><p class="fw-bold"><?= formatDate($me['created_at']) ?></p>
      </div>
    </div>
  </div>
  <div class="col-lg-9">
    <div class="admin-card">
      <div class="card-header-tgu">
        <ul class="nav nav-pills" style="gap:8px">
          <li><button class="btn-tgu" style="padding:7px 16px" onclick="switchTab('info', this)">Thông tin chung</button></li>
          <li><button class="btn-tgu" style="padding:7px 16px;background:#64748b" onclick="switchTab('pass', this)">Đổi mật khẩu</button></li>
        </ul>
      </div>
      <div class="card-body-tgu">
        <!-- Tab info -->
        <div id="tab-info">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Họ và tên *</label><input class="form-control" id="p-hoten" value="<?= htmlspecialchars($me['ho_ten']) ?>"/></div>
            <div class="col-md-6"><label class="form-label">Mã quản trị</label><input class="form-control" value="ADMIN_<?= strtoupper($me['ten_dang_nhap']) ?>" readonly style="background:#f8fafc"/></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" id="p-email" value="<?= htmlspecialchars($me['email'] ?? '') ?>"/></div>
            <div class="col-md-6"><label class="form-label">Số điện thoại</label><input class="form-control" id="p-sdt" value="<?= htmlspecialchars($me['so_dien_thoai'] ?? '') ?>"/></div>
            <div class="col-12"><label class="form-label">Ghi chú</label><textarea class="form-control" id="p-ghichu" rows="3"><?= htmlspecialchars($me['ghi_chu'] ?? '') ?></textarea></div>
          </div>
          <button class="btn-tgu mt-4" onclick="updateInfo()"><i class="fas fa-save me-1"></i>Cập nhật hồ sơ</button>
        </div>
        <!-- Tab pass -->
        <div id="tab-pass" style="display:none">
          <div class="mb-3"><label class="form-label">Mật khẩu hiện tại</label><input type="password" class="form-control" id="p-old"/></div>
          <div class="mb-3"><label class="form-label">Mật khẩu mới</label><input type="password" class="form-control" id="p-new"/></div>
          <div class="mb-4"><label class="form-label">Xác nhận mật khẩu mới</label><input type="password" class="form-control" id="p-cf"/></div>
          <button class="btn btn-danger px-4" onclick="changePass()"><i class="fas fa-key me-1"></i>Đổi mật khẩu</button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script>
function switchTab(tab, btn) {
  document.getElementById('tab-info').style.display = tab === 'info' ? '' : 'none';
  document.getElementById('tab-pass').style.display = tab === 'pass' ? '' : 'none';
}
async function updateInfo() {
  const res = await postData('profile.php', {action:'update_info', ho_ten:document.getElementById('p-hoten').value, email:document.getElementById('p-email').value, so_dien_thoai:document.getElementById('p-sdt').value, ghi_chu:document.getElementById('p-ghichu').value});
  if (res.success) showToast(res.message); else showToast(res.message, 'error');
}
async function changePass() {
  const res = await postData('profile.php', {action:'change_pass', old_pass:document.getElementById('p-old').value, new_pass:document.getElementById('p-new').value, confirm_pass:document.getElementById('p-cf').value});
  if (res.success) { showToast(res.message); ['p-old','p-new','p-cf'].forEach(id=>document.getElementById(id).value=''); }
  else showToast(res.message, 'error');
}
</script>
JS;
require_once '../includes/admin_layout_end.php'; ?>
