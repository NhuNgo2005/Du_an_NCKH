<?php
// giaovien/themcongtrinh.php
require_once '../includes/config.php';
// ---- AJAX ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireLogin('giaovien'); 
    $db  = getDB();
    $uid = $_SESSION['user_id'];
    $action = $_POST['action'];

    if ($action === 'save' || $action === 'update') {
        $ten   = clean($_POST['ten_cong_trinh'] ?? '');
        $hoten = clean($_POST['ho_ten'] ?? '');
        $loai  = clean($_POST['loai_san_pham'] ?? '');
        if (!$ten || !$loai) jsonResponse(false, 'Vui lòng nhập Tên công trình và Loại sản phẩm.');

        $data = [
            'ten_cong_trinh'   => $ten,
            'loai_san_pham'    => $loai,
            'cap_quan_ly'      => clean($_POST['cap_quan_ly'] ?? ''),
            'nam_hoc_id'       => intval($_POST['nam_hoc_id'] ?? 0) ?: null,
            'ngay_cong_bo'     => $_POST['ngay_cong_bo'] ?: null,
            'don_vi_cong_nhan' => clean($_POST['don_vi_cong_nhan'] ?? ''),
            'xe_p_loai'        => clean($_POST['xe_p_loai'] ?? ''),
            'chi_so_issn'      => clean($_POST['chi_so_issn'] ?? ''),
            'thuoc_isi'        => isset($_POST['thuoc_isi']) ? 1 : 0,
            'thuoc_scopus'     => isset($_POST['thuoc_scopus']) ? 1 : 0,
            'vai_tro'          => clean($_POST['vai_tro'] ?? ''),
            'danh_muc_hdgsnn'  => clean($_POST['danh_muc_hdgsnn'] ?? 'chua_xac_dinh'),
            'so_cong_trinh'    => floatval($_POST['so_cong_trinh'] ?? 0),
            'cong_trinh_thua'  => floatval($_POST['cong_trinh_thua'] ?? 0),
            'cong_trinh_tich_luy' => floatval($_POST['cong_trinh_tich_luy'] ?? 0),
            'dinh_muc'         => floatval($_POST['dinh_muc'] ?? 0),
            'tong_cong_trinh'  => floatval($_POST['tong_cong_trinh'] ?? 0),
            'ghi_chu'          => clean($_POST['ghi_chu'] ?? ''),
        ];

        if ($action === 'save') {
            $cols = implode(',', array_keys($data));
            $ph   = implode(',', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO cong_trinh (nguoi_dung_id,$cols,trang_thai) VALUES (?,$ph,'da_gui')");
            $stmt->execute(array_merge([$uid], array_values($data)));
            jsonResponse(true, 'Công trình đã được gửi thành công!', ['id' => $db->lastInsertId()]);
        } else {
            $id = intval($_POST['id'] ?? 0);
            $chk = $db->prepare("SELECT trang_thai FROM cong_trinh WHERE id=? AND nguoi_dung_id=?");
            $chk->execute([$id, $uid]);
            $row = $chk->fetch();
            if (!$row) jsonResponse(false, 'Không tìm thấy công trình.');
            if ($row['trang_thai'] === 'da_duyet') jsonResponse(false, 'Không thể sửa công trình đã được phê duyệt.');

            $sets = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
            $stmt = $db->prepare("UPDATE cong_trinh SET $sets, trang_thai='da_gui' WHERE id=? AND nguoi_dung_id=?");
            $stmt->execute(array_merge(array_values($data), [$id, $uid]));
            jsonResponse(true, 'Đã cập nhật công trình thành công!');
        }
    }
}

// ---- Khởi tạo cho phần render HTML ----
$page_title = 'Khai báo công trình NCKH';
require_once '../includes/gv_layout.php';
$db  = getDB();
$uid = $_SESSION['user_id'];

// ---- Load dữ liệu khi chỉnh sửa ----
$edit_data = null;
$edit_id = intval($_GET['edit'] ?? 0);
if ($edit_id) {
    $stmt = $db->prepare("SELECT * FROM cong_trinh WHERE id=? AND nguoi_dung_id=?");
    $stmt->execute([$edit_id, $uid]);
    $edit_data = $stmt->fetch();
    if ($edit_data && $edit_data['trang_thai'] === 'da_duyet') {
        $edit_data = null;
    }
    if ($edit_data) $page_title = 'Chỉnh sửa công trình';
}

$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();

$v = fn($field, $default = '') => htmlspecialchars($edit_data[$field] ?? $default);
$sel = fn($field, $value) => ($edit_data[$field] ?? '') == $value ? 'selected' : '';
$chk = fn($field) => ($edit_data[$field] ?? 0) ? 'checked' : '';
?>

<div class="ph">
  <h3><i class="fas fa-<?= $edit_data ? 'edit' : 'flask' ?> me-2 text-primary"></i><?= $edit_data ? 'Chỉnh sửa' : 'Khai báo' ?> công trình NCKH</h3>
  <p>Vui lòng điền đầy đủ thông tin theo mẫu của Nhà trường</p>
</div>

<form id="mainForm">
  <?php if ($edit_data): ?>
  <input type="hidden" name="id" value="<?= $edit_id ?>"/>
  <?php endif; ?>

  <!-- SECTION 1 -->
  <div class="gv-card mb-3">
    <div class="card-head" style="background:#f8fafc">
      <span class="ct" style="color:#05578e"><i class="fas fa-info-circle me-2"></i>1. THÔNG TIN CHUNG</span>
    </div>
    <div class="card-bd">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="ho_ten" value="<?= htmlspecialchars($currentUser['ho_ten']  ?? '') ?>" readonly style="background:#f8fafc"/>
        </div>
        <div class="col-md-6">
          <label class="form-label">Chức vụ / Học hàm / Học vị</label>
          <input type="text" class="form-control" name="chuc_vu" value="<?= htmlspecialchars($currentUser['chuc_vu'] ?? '') ?>" readonly style="background:#f8fafc"/>
        </div>
        <div class="col-md-4">
          <label class="form-label">Loại sản phẩm NCKH <span class="text-danger">*</span></label>
          <select class="form-select" name="loai_san_pham">
            <option value="">-- Chọn loại --</option>
            <?php foreach ([
              'Bài báo khoa học (Tạp chí)',
              'Tham luận hội thảo',
              'Hội thảo khoa học',
              'Đề tài/Dự án KH&CN',
              'Tài liệu giảng dạy',
              'Giáo trình',
              'Sách chuyên khảo',
              'Bằng sáng chế/Giải pháp hữu ích',
              '--- Chỉ tiêu đặc biệt ---',
              'Đề tài sinh viên',
              'Đạt giải (viên chức)',
              'Đạt giải (sinh viên)',
              'Quyền tác giả',
              'Sáng kiến',
              'Lịch sử địa phương',
              'Ca khúc / Sáng tác',
            ] as $opt): ?>
            <?php if($opt==='--- Chỉ tiêu đặc biệt ---'): ?>
            <option value="" disabled style="background:#f0f4ff;font-weight:700;color:#05578e">── Chỉ tiêu đặc biệt ──</option>
            <?php continue; endif; ?>
            <option value="<?= $opt ?>" <?= $sel('loai_san_pham', $opt) ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Cấp quản lý</label>
          <select class="form-select" name="cap_quan_ly">
            <?php foreach (['Quốc tế','Cấp Quốc gia','Cấp Bộ/Tỉnh','Cấp Trường (TGU)','Ngoài trường'] as $opt): ?>
            <option value="<?= $opt ?>" <?= $sel('cap_quan_ly', $opt) ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Năm học</label>
          <select class="form-select" name="nam_hoc_id">
            <option value="">-- Chọn --</option>
            <?php foreach ($nam_hoc_list as $nh): ?>
            <option value="<?= $nh['id'] ?>" <?= ($edit_data['nam_hoc_id'] ?? '') == $nh['id'] ? 'selected' : '' ?>><?= htmlspecialchars($nh['ten_nam_hoc']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Tên sản phẩm NCKH <span class="text-danger">*</span></label>
          <textarea class="form-control" name="ten_cong_trinh" rows="3" placeholder="Nhập đầy đủ tên công trình..."><?= $v('ten_cong_trinh') ?></textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label">Ngày công bố / Ngày nghiệm thu</label>
          <input type="date" class="form-control" name="ngay_cong_bo" value="<?= $v('ngay_cong_bo') ?>"/>
        </div>
      </div>
    </div>
  </div>

  <!-- SECTION 2 -->
  <div class="gv-card mb-3">
    <div class="card-head" style="background:#f8fafc">
      <span class="ct" style="color:#05578e"><i class="fas fa-microscope me-2"></i>2. CHỈ SỐ VÀ PHÂN LOẠI</span>
    </div>
    <div class="card-bd">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Đơn vị công nhận / Tên tạp chí</label>
          <input type="text" class="form-control" name="don_vi_cong_nhan" placeholder="Tên tạp chí / Trường / Sở..." value="<?= $v('don_vi_cong_nhan') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Xếp loại</label>
          <input type="text" class="form-control" name="xe_p_loai" placeholder="A, B, C..." value="<?= $v('xe_p_loai') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Chỉ số ISSN / ISBN</label>
          <input type="text" class="form-control" name="chi_so_issn" placeholder="Nhập mã số..." value="<?= $v('chi_so_issn') ?>"/>
        </div>
        <div class="col-md-4">
          <label class="form-label">Vai trò</label>
          <input type="text" class="form-control" name="vai_tro" placeholder="Tác giả chính / Thành viên" value="<?= $v('vai_tro') ?>"/>
        </div>
        <div class="col-md-4">
          <label class="form-label d-block">Thuộc danh mục</label>
          <div class="d-flex gap-3 mt-2">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="thuoc_isi" id="chkISI" <?= $chk('thuoc_isi') ?>/>
              <label class="form-check-label" for="chkISI">ISI</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="thuoc_scopus" id="chkSCO" <?= $chk('thuoc_scopus') ?>/>
              <label class="form-check-label" for="chkSCO">SCOPUS</label>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Danh mục Tạp chí (HĐGSNN)</label>
          <select class="form-select" name="danh_muc_hdgsnn">
            <option value="chua_xac_dinh" <?= $sel('danh_muc_hdgsnn','chua_xac_dinh') ?>>Chưa xác định</option>
            <option value="tinh_diem" <?= $sel('danh_muc_hdgsnn','tinh_diem') ?>>Tính điểm</option>
            <option value="khong_tinh_diem" <?= $sel('danh_muc_hdgsnn','khong_tinh_diem') ?>>Không tính điểm</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- SECTION 3 -->
  <div class="gv-card mb-3">
    <div class="card-head" style="background:#f8fafc">
      <span class="ct" style="color:#05578e"><i class="fas fa-calculator me-2"></i>3. ĐỊNH MỨC VÀ CÔNG TRÌNH TÍCH LŨY</span>
    </div>
    <div class="card-bd">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Số công trình tính</label>
          <input type="number" class="form-control" name="so_cong_trinh" step="0.1" value="<?= $v('so_cong_trinh', '0') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Công trình thừa năm trước</label>
          <input type="number" class="form-control" name="cong_trinh_thua" step="0.1" value="<?= $v('cong_trinh_thua', '0') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Công trình tích lũy</label>
          <input type="number" class="form-control" name="cong_trinh_tich_luy" step="0.1" value="<?= $v('cong_trinh_tich_luy', '0') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Định mức phải trả</label>
          <input type="number" class="form-control" name="dinh_muc" step="0.1" value="<?= $v('dinh_muc', '0') ?>"/>
        </div>
        <div class="col-md-3">
          <label class="form-label">Tổng số công trình</label>
          <input type="number" class="form-control" name="tong_cong_trinh" step="0.1" value="<?= $v('tong_cong_trinh', '0') ?>"/>
        </div>
        <div class="col-12">
          <label class="form-label">Ghi chú</label>
          <textarea class="form-control" name="ghi_chu" rows="2"><?= $v('ghi_chu') ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <!-- Buttons -->
  <div class="d-flex gap-2 justify-content-end mb-4">
    <button type="button" class="btn btn-light px-4" onclick="history.back()">
      <i class="fas fa-arrow-left me-1"></i>Hủy bỏ
    </button>
    <button type="button" class="btn-gv px-4" onclick="submitForm()">
      <i class="fas fa-paper-plane me-1"></i><?= $edit_data ? 'CẬP NHẬT' : 'GỬI CÔNG TRÌNH' ?>
    </button>
  </div>
</form>

<?php
$isEdit = $edit_data ? 'true' : 'false';
$editId = $edit_id;
$extra_script = <<<JS
<script>
const IS_EDIT = $isEdit;
const EDIT_ID = $editId;

async function submitForm() {
  const form = document.getElementById('mainForm');
  const data = new FormData(form);
  data.append('action', IS_EDIT ? 'update' : 'save');
  if (IS_EDIT) data.append('id', EDIT_ID);

  const btn = document.querySelector('[onclick="submitForm()"]');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Đang gửi...';

  try {
    const res = await fetch('themcongtrinh.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) {
      showToast(json.message);
      setTimeout(() => { window.location.href = 'danhsachcongtrinh.php'; }, 1500);
    } else {
      showToast(json.message, 'error');
      btn.disabled = false;
      btn.innerHTML = IS_EDIT ? '<i class="fas fa-save me-1"></i>CẬP NHẬT' : '<i class="fas fa-paper-plane me-1"></i>GỬI CÔNG TRÌNH';
    }
  } catch(e) {
    showToast('Lỗi kết nối. Vui lòng thử lại.', 'error');
    btn.disabled = false;
  }
}
</script>
JS;
require_once '../includes/gv_layout_end.php'; ?>
