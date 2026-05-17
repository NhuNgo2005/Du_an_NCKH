<?php
// admin/phanquyen.php - Phân quyền hệ thống
require_once '../includes/config.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle_status') {
        $id = intval($_POST['id']); 
        $db->prepare("UPDATE nguoi_dung SET trang_thai=IF(trang_thai='active','locked','active') WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Đã cập nhật trạng thái tài khoản.');
    }
    if ($action === 'reset_pass') {
        $id = intval($_POST['id']);
        $newpass = clean($_POST['new_pass'] ?? '');
        if (!$newpass || strlen($newpass) < 6) jsonResponse(false, 'Mật khẩu phải có ít nhất 6 ký tự.');
        $db->prepare("UPDATE nguoi_dung SET mat_khau=MD5(?) WHERE id=?")->execute([$newpass, $id]);
        jsonResponse(true, 'Đã đặt lại mật khẩu.');
    }
}
$page_title = 'Phân quyền hệ thống';
require_once '../includes/admin_layout.php';
$users = $db->query("SELECT nd.*, dv.ten_don_vi FROM nguoi_dung nd LEFT JOIN don_vi dv ON nd.don_vi_id=dv.id ORDER BY nd.quyen, nd.ho_ten")->fetchAll();
?>
<div class="page-header">
  <h3><i class="fas fa-user-shield me-2 text-primary"></i>Phân quyền hệ thống</h3>
  <p>Kiểm soát tài khoản và trạng thái người dùng trên hệ thống</p>
</div>

<div class="admin-card">
  <div class="card-header-tgu">
    <span class="card-title">Danh sách người dùng</span>
    <div style="position:relative">
      <input type="text" id="searchQ" class="form-control form-control-sm" placeholder="Tìm kiếm..." style="width:200px;padding-left:30px" oninput="filterTable()"/>
      <i class="fas fa-search" style="position:absolute;left:9px;top:50%;transform:translateY(-50%);color:#bbb;font-size:.8rem"></i>
    </div>
  </div>
  <div class="table-responsive">
    <table class="tbl" id="userTable">
      <thead><tr><th>Tên đăng nhập</th><th>Họ và tên</th><th>Nhóm quyền</th><th>Đơn vị</th><th>Đăng nhập cuối</th><th class="text-center">Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr data-search="<?= htmlspecialchars(strtolower($u['ho_ten'].' '.$u['ten_dang_nhap'])) ?>">
          <td><code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;font-size:.82rem"><?= htmlspecialchars($u['ten_dang_nhap']) ?></code></td>
          <td><div class="fw-bold"><?= htmlspecialchars($u['ho_ten']) ?></div></td>
          <td><?php if ($u['quyen']==='admin'): ?><span class="badge bg-dark text-white" style="font-size:.72rem">Quản trị viên</span><?php else: ?><span class="badge badge-gv" style="font-size:.72rem">Giảng viên</span><?php endif; ?></td>
          <td class="small text-muted"><?= htmlspecialchars($u['ten_don_vi'] ?? '--') ?></td>
          <td class="small text-muted"><?= $u['lan_cuoi_dang_nhap'] ? date('d/m/Y H:i', strtotime($u['lan_cuoi_dang_nhap'])) : '--' ?></td>
          <td class="text-center">
            <?php if ($u['trang_thai']==='active'): ?><span class="text-success"><i class="fas fa-unlock-alt"></i></span>
            <?php else: ?><span class="text-danger"><i class="fas fa-lock"></i></span><?php endif; ?>
          </td>
          <td class="text-end">
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
            <button class="btn-icon-sm" title="Đặt lại MK" onclick="openReset(<?= $u['id'] ?>, '<?= htmlspecialchars($u['ho_ten']) ?>')"><i class="fas fa-key"></i></button>
            <button class="btn-icon-sm <?= $u['trang_thai']==='active' ? 'danger' : 'success' ?>" title="<?= $u['trang_thai']==='active'?'Khóa':'Mở khóa' ?>" onclick="toggleStatus(<?= $u['id'] ?>)">
              <i class="fas fa-<?= $u['trang_thai']==='active'?'user-lock':'user-check' ?>"></i>
            </button>
            <?php else: ?><span class="small text-muted">(Tài khoản của bạn)</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal đặt lại mật khẩu -->
<div class="modal fade" id="resetModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px">
      <div class="modal-header modal-header-tgu">
        <h6 class="modal-title fw-bold"><i class="fas fa-key me-2"></i>Đặt lại mật khẩu</h6>
        <button class="btn-close" data-bs-dismiss="modal" style="filter:brightness(0) invert(1)"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" id="reset-id"/>
        <p class="text-muted small mb-3">Đặt mật khẩu mới cho: <strong id="reset-name"></strong></p>
        <label class="form-label">Mật khẩu mới *</label>
        <input type="text" class="form-control" id="reset-pass" placeholder="Tối thiểu 6 ký tự"/>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
        <button class="btn btn-warning" onclick="submitReset()"><i class="fas fa-save me-1"></i>Đặt lại</button>
      </div>
    </div>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script>
function filterTable(){const q=document.getElementById('searchQ').value.toLowerCase();document.querySelectorAll('#userTable tbody tr').forEach(tr=>{tr.style.display=tr.dataset.search?.includes(q)?'':'none'});}
async function toggleStatus(id){const res=await postData('phanquyen.php',{action:'toggle_status',id});if(res.success){showToast(res.message);setTimeout(()=>location.reload(),1000);}else showToast(res.message,'error');}
function openReset(id,name){document.getElementById('reset-id').value=id;document.getElementById('reset-name').textContent=name;document.getElementById('reset-pass').value='';new bootstrap.Modal(document.getElementById('resetModal')).show();}
async function submitReset(){const res=await postData('phanquyen.php',{action:'reset_pass',id:document.getElementById('reset-id').value,new_pass:document.getElementById('reset-pass').value});if(res.success){bootstrap.Modal.getInstance(document.getElementById('resetModal')).hide();showToast(res.message);}else showToast(res.message,'error');}
</script>
JS;
require_once '../includes/admin_layout_end.php'; ?>
