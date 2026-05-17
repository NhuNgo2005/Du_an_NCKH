<?php
// admin/taikhoan.php - Cấp tài khoản giảng viên
require_once '../includes/config.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $ho_ten      = clean($_POST['ho_ten'] ?? '');
        $ten_dang_nhap = clean($_POST['ten_dang_nhap'] ?? '');
        $chuc_vu     = clean($_POST['chuc_vu'] ?? '');
        $don_vi_id   = intval($_POST['don_vi_id'] ?? 0);
        $email       = clean($_POST['email'] ?? '');
        $mat_khau    = $_POST['mat_khau'] ?? '';

        if (!$ho_ten || !$ten_dang_nhap) jsonResponse(false, 'Vui lòng nhập họ tên và tên đăng nhập.');

        if ($action === 'add') {
            if (!$mat_khau) jsonResponse(false, 'Vui lòng nhập mật khẩu.');
            // Kiểm tra trùng
            $check = $db->prepare("SELECT id FROM nguoi_dung WHERE ten_dang_nhap = ?");
            $check->execute([$ten_dang_nhap]);
            if ($check->fetch()) jsonResponse(false, 'Tên đăng nhập đã tồn tại!');

            $stmt = $db->prepare("INSERT INTO nguoi_dung (ho_ten, ten_dang_nhap, mat_khau, chuc_vu, don_vi_id, email, quyen) VALUES (?,?,MD5(?),?,?,?,'giaovien')");
            $stmt->execute([$ho_ten, $ten_dang_nhap, $mat_khau, $chuc_vu, $don_vi_id ?: null, $email]);
            jsonResponse(true, 'Đã tạo tài khoản thành công!', ['id' => $db->lastInsertId()]);
        } else {
            $id = intval($_POST['id'] ?? 0);
            if ($mat_khau) {
                $stmt = $db->prepare("UPDATE nguoi_dung SET ho_ten=?,chuc_vu=?,don_vi_id=?,email=?,mat_khau=MD5(?) WHERE id=? AND quyen='giaovien'");
                $stmt->execute([$ho_ten, $chuc_vu, $don_vi_id ?: null, $email, $mat_khau, $id]);
            } else {
                $stmt = $db->prepare("UPDATE nguoi_dung SET ho_ten=?,chuc_vu=?,don_vi_id=?,email=? WHERE id=? AND quyen='giaovien'");
                $stmt->execute([$ho_ten, $chuc_vu, $don_vi_id ?: null, $email, $id]);
            }
            jsonResponse(true, 'Đã cập nhật tài khoản!');
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM nguoi_dung WHERE id=? AND quyen='giaovien'")->execute([$id]);
        jsonResponse(true, 'Đã xóa tài khoản.');
    }

    if ($action === 'toggle_status') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE nguoi_dung SET trang_thai = IF(trang_thai='active','locked','active') WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Đã cập nhật trạng thái.');
    }
}
$page_title = 'Cấp tài khoản Giảng viên';
require_once '../includes/admin_layout.php';
// ---- Lấy danh sách ----
$search = clean($_GET['q'] ?? '');
$sql = "SELECT nd.*, dv.ten_don_vi FROM nguoi_dung nd LEFT JOIN don_vi dv ON nd.don_vi_id=dv.id WHERE nd.quyen='giaovien'";
$params = [];
if ($search) {
    $sql .= " AND (nd.ho_ten LIKE ? OR nd.ten_dang_nhap LIKE ? OR nd.email LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= " ORDER BY nd.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$accounts = $stmt->fetchAll();

$donvi_list = $db->query("SELECT id, ten_don_vi FROM don_vi ORDER BY ten_don_vi")->fetchAll();
?>

<div class="page-header">
  <h3><i class="fas fa-user-plus me-2 text-primary"></i>Cấp tài khoản Giảng viên</h3>
  <p>Tạo và quản lý tài khoản đăng nhập cho giảng viên trong hệ thống</p>
</div>

<div class="row g-3">
  <div class="col-xl-4 col-lg-5">
    <div class="admin-card">
      <div class="card-header-tgu">
        <span class="card-title" id="formCardTitle"><i class="fas fa-plus me-1"></i> Thêm tài khoản mới</span>
      </div>
      <div class="card-body-tgu">
        <input type="hidden" id="edit-id" value=""/>
        <div class="mb-3">
          <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="f-hoten" placeholder="Nguyễn Văn A"/>
        </div>
        <div class="mb-3">
          <label class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="f-tendangnhap" placeholder="gv001"/>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Chức vụ</label>
            <input type="text" class="form-control" id="f-chucvu" placeholder="Giảng viên"/>
          </div>
          <div class="col-6">
            <label class="form-label">Đơn vị</label>
            <select class="form-select" id="f-donvi">
              <option value="">-- Chọn --</option>
              <?php foreach ($donvi_list as $dv): ?>
              <option value="<?= $dv['id'] ?>"><?= htmlspecialchars($dv['ten_don_vi']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email công vụ</label>
          <input type="email" class="form-control" id="f-email" placeholder="gv@tgu.edu.vn"/>
        </div>
        <div class="mb-4">
          <label class="form-label">Mật khẩu <span class="text-danger" id="passRequired">*</span></label>
          <input type="text" class="form-control" id="f-matkhau" placeholder="Tối thiểu 6 ký tự"/>
          <small class="text-muted" id="passHint" style="display:none">Bỏ trống nếu không đổi mật khẩu</small>
        </div>
        <div class="d-grid gap-2">
          <button class="btn-tgu w-100" style="justify-content:center;padding:12px" onclick="saveAccount()">
            <i class="fas fa-save me-1"></i><span id="btnText">XÁC NHẬN LƯU</span>
          </button>
          <button id="btnCancel" class="btn btn-light btn-sm" onclick="resetForm()" style="display:none;border-radius:8px">
            <i class="fas fa-times me-1"></i>Hủy chỉnh sửa
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="col-xl-8 col-lg-7">
    <div class="admin-card">
      <div class="card-header-tgu">
        <span class="card-title"><i class="fas fa-list me-1"></i> Danh sách tài khoản GV</span>
        <div style="position:relative">
          <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Tìm kiếm..." style="width:200px;padding-left:30px" oninput="filterTable()"/>
          <i class="fas fa-search" style="position:absolute;left:9px;top:50%;transform:translateY(-50%);color:#bbb;font-size:.8rem"></i>
        </div>
      </div>
      <div class="table-responsive">
        <table class="tbl" id="accountTable">
          <thead>
            <tr>
              <th>Giảng viên</th>
              <th>Đơn vị</th>
              <th>Tài khoản</th>
              <th class="text-center">Trạng thái</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($accounts as $acc): ?>
            <tr data-search="<?= htmlspecialchars(strtolower($acc['ho_ten'].' '.$acc['ten_dang_nhap'])) ?>">
              <td>
                <div class="fw-bold"><?= htmlspecialchars($acc['ho_ten']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($acc['email'] ?? '') ?></div>
              </td>
              <td>
                <div class="small"><?= htmlspecialchars($acc['ten_don_vi'] ?? '--') ?></div>
                <div class="small text-muted"><?= htmlspecialchars($acc['chuc_vu'] ?? '') ?></div>
              </td>
              <td>
                <code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;font-size:.82rem"><?= htmlspecialchars($acc['ten_dang_nhap']) ?></code>
              </td>
              <td class="text-center">
                <?php if ($acc['trang_thai'] === 'active'): ?>
                  <span style="color:#16a34a"><i class="fas fa-unlock-alt"></i></span>
                <?php else: ?>
                  <span style="color:#dc2626"><i class="fas fa-lock"></i></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <button class="btn-icon-sm" title="Chỉnh sửa" onclick='loadEdit(<?= json_encode($acc) ?>)'><i class="fas fa-edit"></i></button>
                <button class="btn-icon-sm <?= $acc['trang_thai']==='active' ? '' : 'success' ?>" title="<?= $acc['trang_thai']==='active' ? 'Khóa' : 'Mở khóa' ?>" onclick="toggleStatus(<?= $acc['id'] ?>, this)">
                  <i class="fas fa-<?= $acc['trang_thai']==='active' ? 'user-lock' : 'user-check' ?>"></i>
                </button>
                <button class="btn-icon-sm danger" title="Xóa" onclick="deleteAccount(<?= $acc['id'] ?>)"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($accounts)): ?>
            <tr><td colspan="5" class="text-center py-5 text-muted">Chưa có tài khoản nào</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script>
function filterTable() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#accountTable tbody tr').forEach(tr => {
    tr.style.display = tr.dataset.search?.includes(q) ? '' : 'none';
  });
}

function loadEdit(acc) {
  document.getElementById('edit-id').value = acc.id;
  document.getElementById('f-hoten').value = acc.ho_ten;
  document.getElementById('f-tendangnhap').value = acc.ten_dang_nhap;
  document.getElementById('f-chucvu').value = acc.chuc_vu || '';
  document.getElementById('f-donvi').value = acc.don_vi_id || '';
  document.getElementById('f-email').value = acc.email || '';
  document.getElementById('f-matkhau').value = '';
  document.getElementById('formCardTitle').innerHTML = '<i class="fas fa-edit me-1"></i> Chỉnh sửa tài khoản';
  document.getElementById('btnText').textContent = 'LƯU THAY ĐỔI';
  document.getElementById('btnCancel').style.display = 'block';
  document.getElementById('passRequired').style.display = 'none';
  document.getElementById('passHint').style.display = 'block';
  window.scrollTo({top: 0, behavior: 'smooth'});
}

function resetForm() {
  document.getElementById('edit-id').value = '';
  document.getElementById('f-hoten').value = '';
  document.getElementById('f-tendangnhap').value = '';
  document.getElementById('f-chucvu').value = '';
  document.getElementById('f-donvi').value = '';
  document.getElementById('f-email').value = '';
  document.getElementById('f-matkhau').value = '';
  document.getElementById('formCardTitle').innerHTML = '<i class="fas fa-plus me-1"></i> Thêm tài khoản mới';
  document.getElementById('btnText').textContent = 'XÁC NHẬN LƯU';
  document.getElementById('btnCancel').style.display = 'none';
  document.getElementById('passRequired').style.display = 'inline';
  document.getElementById('passHint').style.display = 'none';
}

async function saveAccount() {
  const id = document.getElementById('edit-id').value;
  const data = {
    action: id ? 'edit' : 'add', id,
    ho_ten: document.getElementById('f-hoten').value,
    ten_dang_nhap: document.getElementById('f-tendangnhap').value,
    chuc_vu: document.getElementById('f-chucvu').value,
    don_vi_id: document.getElementById('f-donvi').value,
    email: document.getElementById('f-email').value,
    mat_khau: document.getElementById('f-matkhau').value,
  };
  const res = await postData('taikhoan.php', data);
  if (res.success) { showToast(res.message); setTimeout(() => location.reload(), 1500); }
  else showToast(res.message, 'error');
}

async function deleteAccount(id) {
  confirmAction('Xóa tài khoản này? Dữ liệu công trình vẫn được giữ lại.', async () => {
    const res = await postData('taikhoan.php', { action: 'delete', id });
    if (res.success) { showToast(res.message); setTimeout(() => location.reload(), 1500); }
    else showToast(res.message, 'error');
  });
}

async function toggleStatus(id, btn) {
  const res = await postData('taikhoan.php', { action: 'toggle_status', id });
  if (res.success) {
    showToast(res.message);
    
    const row = btn.closest('tr');
    const statusCell = row.querySelector('td:nth-child(4)');
    const isNowLocked = btn.querySelector('i').classList.contains('fa-user-lock');
    if (isNowLocked) {
      // Vừa khóa
      statusCell.innerHTML = '<span style="color:#dc2626"><i class="fas fa-lock"></i></span>';
      btn.title = 'Mở khóa';
      btn.className = 'btn-icon-sm success';
      btn.querySelector('i').className = 'fas fa-user-check';
    } else {
      // Vừa mở khóa
      statusCell.innerHTML = '<span style="color:#16a34a"><i class="fas fa-unlock-alt"></i></span>';
      btn.title = 'Khóa';
      btn.className = 'btn-icon-sm';
      btn.querySelector('i').className = 'fas fa-user-lock';
    }
  } else {
    showToast(res.message, 'error');
  }
}
</script>
JS;
require_once '../includes/admin_layout_end.php'; ?>
