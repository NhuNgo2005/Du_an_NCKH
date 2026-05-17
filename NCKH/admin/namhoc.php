<?php
// admin/namhoc.php
require_once '../includes/config.php';
$page_title = 'Năm học & Đợt kê khai';
require_once '../includes/admin_layout.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $ten  = clean($_POST['ten_nam_hoc'] ?? '');
        $bd   = $_POST['ngay_bat_dau'] ?? '';
        $kt   = $_POST['ngay_ket_thuc'] ?? '';
        $dot  = clean($_POST['dot_ke_khai'] ?? '');
        $ts   = $_POST['trang_thai'] ?? 'dang_thuc_hien';
        if (!$ten || !$bd || !$kt) jsonResponse(false, 'Vui lòng nhập đầy đủ thông tin.');
        if ($action === 'add') {
            $db->prepare("INSERT INTO nam_hoc (ten_nam_hoc, ngay_bat_dau, ngay_ket_thuc, dot_ke_khai, trang_thai) VALUES (?,?,?,?,?)")
               ->execute([$ten, $bd, $kt, $dot, $ts]);
        } else {
            $db->prepare("UPDATE nam_hoc SET ten_nam_hoc=?,ngay_bat_dau=?,ngay_ket_thuc=?,dot_ke_khai=?,trang_thai=? WHERE id=?")
               ->execute([$ten, $bd, $kt, $dot, $ts, intval($_POST['id'])]);
        }
        jsonResponse(true, 'Lưu thành công!');
    }
    if ($action === 'delete') {
        $db->prepare("DELETE FROM nam_hoc WHERE id=?")->execute([intval($_POST['id'])]);
        jsonResponse(true, 'Đã xóa.');
    }
}
$list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();
?>
<div class="page-header">
  <h3><i class="fas fa-calendar-check me-2 text-primary"></i>Năm học & Đợt kê khai</h3>
  <p>Quản lý các năm học và thời hạn kê khai nghiên cứu khoa học</p>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="admin-card">
      <div class="card-header-tgu"><span class="card-title" id="fTitle"><i class="fas fa-plus me-1"></i> Thêm năm học</span></div>
      <div class="card-body-tgu">
        <input type="hidden" id="edit-id"/>
        <div class="mb-3"><label class="form-label">Tên năm học *</label><input class="form-control" id="f-ten" placeholder="2025-2026"/></div>
        <div class="mb-3"><label class="form-label">Ngày bắt đầu *</label><input type="date" class="form-control" id="f-bd"/></div>
        <div class="mb-3"><label class="form-label">Ngày kết thúc *</label><input type="date" class="form-control" id="f-kt"/></div>
        <div class="mb-3"><label class="form-label">Đợt kê khai</label><input class="form-control" id="f-dot" placeholder="Đợt 1 (HKI)"/></div>
        <div class="mb-4"><label class="form-label">Trạng thái</label>
          <select class="form-select" id="f-ts">
            <option value="dang_thuc_hien">Đang thực hiện</option>
            <option value="da_dong_so">Đã đóng sổ</option>
          </select>
        </div>
        <button class="btn-tgu w-100" style="justify-content:center;padding:11px" onclick="save()"><i class="fas fa-save me-1"></i><span id="btnT">Lưu</span></button>
        <button id="btnC" class="btn btn-light btn-sm w-100 mt-2" onclick="reset()" style="display:none;border-radius:8px">Hủy</button>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="admin-card">
      <div class="card-header-tgu"><span class="card-title"><i class="fas fa-list me-1"></i> Danh sách năm học</span></div>
      <div class="table-responsive">
        <table class="tbl">
          <thead><tr><th>Năm học</th><th>Bắt đầu</th><th>Kết thúc</th><th>Đợt kê khai</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
          <tbody>
            <?php foreach ($list as $nh): ?>
            <tr>
              <td class="fw-bold text-primary"><?= htmlspecialchars($nh['ten_nam_hoc']) ?></td>
              <td class="small text-muted"><?= formatDate($nh['ngay_bat_dau']) ?></td>
              <td class="small text-muted"><?= formatDate($nh['ngay_ket_thuc']) ?></td>
              <td class="small"><?= htmlspecialchars($nh['dot_ke_khai'] ?? '--') ?></td>
              <td>
                <?php if ($nh['trang_thai']==='dang_thuc_hien'): ?>
                  <span class="badge-st approved"><i class="fas fa-sync-alt fa-spin me-1"></i>Đang thực hiện</span>
                <?php else: ?>
                  <span class="badge-st rejected"><i class="fas fa-lock me-1"></i>Đã đóng sổ</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <button class="btn-icon-sm" onclick='loadEdit(<?= json_encode($nh) ?>)'><i class="fas fa-edit"></i></button>
                <button class="btn-icon-sm danger" onclick="del(<?= $nh['id'] ?>)"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$extra_script = <<<'JS'
<script>
function loadEdit(d) {
  document.getElementById('edit-id').value=d.id;
  document.getElementById('f-ten').value=d.ten_nam_hoc;
  document.getElementById('f-bd').value=d.ngay_bat_dau;
  document.getElementById('f-kt').value=d.ngay_ket_thuc;
  document.getElementById('f-dot').value=d.dot_ke_khai||'';
  document.getElementById('f-ts').value=d.trang_thai;
  document.getElementById('fTitle').innerHTML='<i class="fas fa-edit me-1"></i> Chỉnh sửa';
  document.getElementById('btnT').textContent='Lưu thay đổi';
  document.getElementById('btnC').style.display='block';
}
function reset() {
  ['edit-id','f-ten','f-bd','f-kt','f-dot'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('f-ts').value='dang_thuc_hien';
  document.getElementById('fTitle').innerHTML='<i class="fas fa-plus me-1"></i> Thêm năm học';
  document.getElementById('btnT').textContent='Lưu';
  document.getElementById('btnC').style.display='none';
}
async function save() {
  const id=document.getElementById('edit-id').value;
  const res=await postData('namhoc.php',{action:id?'edit':'add',id,ten_nam_hoc:document.getElementById('f-ten').value,ngay_bat_dau:document.getElementById('f-bd').value,ngay_ket_thuc:document.getElementById('f-kt').value,dot_ke_khai:document.getElementById('f-dot').value,trang_thai:document.getElementById('f-ts').value});
  if(res.success){showToast(res.message);setTimeout(()=>location.reload(),1200);}else showToast(res.message,'error');
}
async function del(id){
  confirmAction('Xóa năm học này?',async()=>{
    const res=await postData('namhoc.php',{action:'delete',id});
    if(res.success){showToast(res.message);setTimeout(()=>location.reload(),1200);}
  });
}
</script>
JS;
require_once '../includes/admin_layout_end.php'; ?>
