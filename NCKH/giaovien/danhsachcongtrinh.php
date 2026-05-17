<?php
// giaovien/danhsachcongtrinh.php - Danh sách công trình của giảng viên
require_once '../includes/config.php';
$page_title = 'Danh sách công trình NCKH';
require_once '../includes/gv_layout.php';
$db  = getDB();
$uid = $_SESSION['user_id'];

// AJAX xử lý xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'xoa') {
        $id = intval($_POST['id']);
        $ct = $db->prepare("SELECT trang_thai FROM cong_trinh WHERE id=? AND nguoi_dung_id=?");
        $ct->execute([$id, $uid]);
        $row = $ct->fetch();
        if (!$row) jsonResponse(false, 'Không tìm thấy công trình.');
        if ($row['trang_thai'] === 'da_duyet') jsonResponse(false, 'Không thể xóa công trình đã được phê duyệt.');
        $db->prepare("DELETE FROM cong_trinh WHERE id=? AND nguoi_dung_id=?")->execute([$id, $uid]);
        jsonResponse(true, 'Đã xóa công trình.');
    }
}

// Lấy thông tin giảng viên
$currentUser = getCurrentUser();

// Lấy danh sách công trình
$filter_status = $_GET['status'] ?? 'all';
$filter_year   = $_GET['year']   ?? 'all';
$search        = clean($_GET['q'] ?? '');

$sql = "SELECT ct.*, nh.ten_nam_hoc FROM cong_trinh ct
        LEFT JOIN nam_hoc nh ON ct.nam_hoc_id = nh.id
        WHERE ct.nguoi_dung_id = ?";
$params = [$uid];
if ($filter_status !== 'all') { $sql .= " AND ct.trang_thai = ?"; $params[] = $filter_status; }
if ($filter_year   !== 'all') { $sql .= " AND nh.ten_nam_hoc = ?"; $params[] = $filter_year; }
if ($search) { $sql .= " AND ct.ten_cong_trinh LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY ct.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();
$tong  = count($list);
$cho   = count(array_filter($list, fn($r) => $r['trang_thai']==='da_gui'));
$duyet = count(array_filter($list, fn($r) => $r['trang_thai']==='da_duyet'));
$tchoi = count(array_filter($list, fn($r) => $r['trang_thai']==='tu_choi'));
?>

<!-- CSS riêng -->
<style>
.section-title-modal {
  background:#f1f5f9;padding:7px 14px;font-weight:700;border-left:4px solid #05578e;
  margin:18px 0 13px;color:#05578e;font-size:.88rem;border-radius:0 5px 5px 0;
}
.info-label-sm { font-size:.75rem;color:#64748b;margin-bottom:3px;font-weight:600;text-transform:uppercase;display:block; }
.form-control:disabled { background:#f8fafc!important;border:1px solid #e2e8f0!important;color:#1e293b;opacity:1; }
.modal-hd-gv2 { background:linear-gradient(135deg,#1a3a52,#1976d2);color:#fff;padding:18px 24px;border-radius:12px 12px 0 0; }
/* Excel Preview Overlay */
#previewOverlay {
  position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);
  z-index:20000;display:none;justify-content:center;align-items:center;
}
.preview-modal {
  background:#fff;width:97%;max-width:1200px;max-height:92vh;border-radius:12px;
  padding:25px;overflow-y:auto;position:relative;
}
.excel-table-preview { width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10px;margin-top:20px; }
.excel-table-preview th,.excel-table-preview td { border:1px solid #000;padding:4px;text-align:center; }
.excel-table-preview td.left { text-align:left; }
@media print {
  body { background:#fff!important; }
  #print-zone, #print-zone * { visibility:visible; }
  body * { visibility:hidden; }
  #print-zone { position:fixed;inset:0;background:#fff;padding:15mm 20mm;font-family:'Times New Roman',serif;font-size:11pt;visibility:visible; }
  @page { size:A4;margin:15mm; }
}
#print-zone { display:none; }
.info-table { width:100%;border-collapse:collapse;margin-bottom:10px; }
.info-table td { padding:4px 2px;vertical-align:top;border-bottom:1px dotted #ccc; }
.label-print { font-weight:bold;width:32%; }
.section-title-print { border-left:4px solid #000;padding-left:8px;font-weight:bold;text-transform:uppercase;margin:10px 0;font-size:11pt;background:#f9f9f9; }
.signature-section { margin-top:20px;display:grid;grid-template-columns:1fr 1fr 1fr;text-align:center; }
.signature-box { display:flex;flex-direction:column;justify-content:space-between;height:120px; }
</style>

<div class="ph d-flex justify-content-between align-items-start">
  <div>
    <h3><i class="fas fa-layer-group me-2 text-primary"></i>Danh sách công trình NCKH</h3>
    <p>Quản lý toàn bộ công trình nghiên cứu khoa học của bạn</p>
  </div>
  <a href="themcongtrinh.php" class="btn-gv"><i class="fas fa-plus me-1"></i>Thêm công trình</a>
</div>

<div class="row g-3 mb-3">
  <?php $statCards = [
    ['Tổng công trình','#eff6ff','#1d4ed8','fa-copy',$tong],
    ['Chờ duyệt','#fff7ed','#c2410c','fa-paper-plane',$cho],
    ['Đã duyệt','#f0fdf4','#16a34a','fa-check-double',$duyet],
    ['Từ chối','#fef2f2','#dc2626','fa-times-circle',$tchoi],
  ]; foreach ($statCards as [$lbl,$bg,$clr,$ico,$val]): ?>
  <div class="col-md-3">
    <div class="stat-mini">
      <div class="ico" style="background:<?=$bg?>;color:<?=$clr?>"><i class="fas <?=$ico?>"></i></div>
      <div><div class="val" style="color:<?=$clr?>"><?=$val?></div><div class="lbl"><?=$lbl?></div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Filter + Xuất Excel cá nhân -->
<div class="gv-card mb-3">
  <div class="card-bd py-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
      <div style="position:relative">
        <input type="text" name="q" class="form-control" placeholder="Tìm tên công trình..."
               value="<?=htmlspecialchars($search)?>" style="width:220px;padding-left:32px"/>
        <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#bbb;font-size:.8rem"></i>
      </div>
      <select name="status" class="form-select" style="width:160px">
        <option value="all" <?=$filter_status==='all'?'selected':''?>>Tất cả trạng thái</option>
        <option value="da_gui"   <?=$filter_status==='da_gui'?'selected':''?>>Chờ duyệt</option>
        <option value="da_duyet" <?=$filter_status==='da_duyet'?'selected':''?>>Đã duyệt</option>
        <option value="tu_choi"  <?=$filter_status==='tu_choi'?'selected':''?>>Từ chối</option>
      </select>
      <select name="year" class="form-select" style="width:155px">
        <option value="all" <?=$filter_year==='all'?'selected':''?>>Tất cả năm học</option>
        <?php foreach ($nam_hoc_list as $nh): ?>
        <option value="<?=$nh['ten_nam_hoc']?>" <?=$filter_year===$nh['ten_nam_hoc']?'selected':''?>>
          <?=htmlspecialchars($nh['ten_nam_hoc'])?>
        </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-gv" style="padding:8px 16px">Lọc</button>
      <?php if ($search || $filter_status!=='all' || $filter_year!=='all'): ?>
        <a href="danhsachcongtrinh.php" class="btn btn-light btn-sm" style="border-radius:8px">Xóa lọc</a>
      <?php endif; ?>
      <button type="button" class="btn-gv ms-auto" style="padding:8px 14px;background:#16a34a"
              onclick="exportExcelMe()">
        <i class="fas fa-file-excel me-1"></i>Xuất Excel (Mẫu số 2)
      </button>
    </form>
  </div>
</div>

<!-- Table -->
<div class="gv-card">
  <div class="table-responsive">
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:40%">Tên công trình</th>
          <th>Loại sản phẩm</th>
          <th>Năm học</th>
          <th>Trạng thái</th>
          <th>Ngày gửi</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($list as $ct): ?>
        <tr>
          <td>
            <div style="font-weight:600;font-size:.86rem;line-height:1.4;color:#1e293b">
              <?=htmlspecialchars(mb_strimwidth($ct['ten_cong_trinh'],0,75,'...'))?>
            </div>
            <?php if ($ct['trang_thai']==='tu_choi' && $ct['ly_do_tu_choi']): ?>
            <div class="small text-danger mt-1"><i class="fas fa-comment-alt me-1"></i>
              <?=htmlspecialchars(mb_strimwidth($ct['ly_do_tu_choi'],0,55,'...'))?>
            </div>
            <?php endif; ?>
          </td>
          <td class="small text-muted"><?=htmlspecialchars(mb_strimwidth($ct['loai_san_pham']??'--',0,30,'...'))?></td>
          <td class="small text-muted"><?=htmlspecialchars($ct['ten_nam_hoc']??'--')?></td>
          <td><?=statusBadge($ct['trang_thai'])?></td>
          <td class="small text-muted"><?=formatDate($ct['created_at'])?></td>
          <td class="text-end" style="white-space:nowrap">
            <button class="btn-icon-sm" title="Chi tiết đầy đủ"
                    onclick='openDetail(<?=json_encode($ct, JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>
              <i class="fas fa-eye"></i>
            </button>
            <?php if ($ct['trang_thai'] !== 'da_duyet'): ?>
            <button class="btn-icon-sm" title="Chỉnh sửa"
                    onclick="location.href='themcongtrinh.php?edit=<?=$ct['id']?>'">
              <i class="fas fa-edit"></i>
            </button>
            <button class="btn-icon-sm danger" title="Xóa" onclick="xoaCT(<?=$ct['id']?>)">
              <i class="fas fa-trash"></i>
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center py-5 text-muted">
          <i class="fas fa-inbox fa-2x d-block mb-2"></i>
          Chưa có công trình nào. <a href="themcongtrinh.php" class="text-primary">Thêm công trình mới →</a>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== MODAL CHI TIẾT===== -->
<div class="modal fade" id="detailModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-hd-gv2">
        <h6 class="fw-bold mb-0"><i class="fas fa-file-alt me-2"></i>CHI TIẾT CÔNG TRÌNH NCKH</h6>
        <button class="btn-close mt-1" data-bs-dismiss="modal" style="filter:brightness(0) invert(1)"></button>
      </div>
      <div class="modal-body p-4">
        <div id="detail-status-banner"></div>
        <div class="section-title-modal mt-0"><i class="fas fa-user me-2"></i>1. THÔNG TIN CHUNG</div>
        <div class="row g-3">
          <div class="col-md-4"><label class="info-label-sm">Họ và tên</label><input id="d-hoten" type="text" class="form-control" disabled/></div>
          <div class="col-md-4"><label class="info-label-sm">Học vị / Chức vụ</label><input id="d-chucvu" type="text" class="form-control" disabled/></div>
          <div class="col-md-4"><label class="info-label-sm">Năm học</label><input id="d-namhoc" type="text" class="form-control" disabled/></div>
          <div class="col-md-4"><label class="info-label-sm">Loại sản phẩm</label><input id="d-loai" type="text" class="form-control" disabled/></div>
          <div class="col-md-4"><label class="info-label-sm">Cấp quản lý</label><input id="d-cap" type="text" class="form-control" disabled/></div>
          <div class="col-md-4"><label class="info-label-sm">Ngày công bố / Nghiệm thu</label><input id="d-ngay" type="text" class="form-control" disabled/></div>
          <div class="col-12"><label class="info-label-sm">Tên sản phẩm NCKH</label><textarea id="d-ten" class="form-control" rows="2" disabled></textarea></div>
        </div>
        <div class="section-title-modal"><i class="fas fa-microscope me-2"></i>2. CHỈ SỐ VÀ PHÂN LOẠI</div>
        <div class="row g-3">
          <div class="col-md-5"><label class="info-label-sm">Đơn vị công nhận / Tên tạp chí</label><input id="d-donvi" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Xếp loại</label><input id="d-xeploai" type="text" class="form-control text-center fw-bold" disabled/></div>
          <div class="col-md-3"><label class="info-label-sm">ISSN / ISBN</label><input id="d-issn" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Vai trò</label><input id="d-vaitro" type="text" class="form-control" disabled/></div>
          <div class="col-md-3"><label class="info-label-sm">Danh mục ISI</label><input id="d-isi" type="text" class="form-control" disabled/></div>
          <div class="col-md-3"><label class="info-label-sm">Danh mục SCOPUS</label><input id="d-scopus" type="text" class="form-control" disabled/></div>
          <div class="col-md-6"><label class="info-label-sm">Danh mục HĐGSNN</label><input id="d-hdgsnn" type="text" class="form-control" disabled/></div>
        </div>
        <div class="section-title-modal"><i class="fas fa-calculator me-2"></i>3. ĐỊNH MỨC VÀ TÍCH LŨY</div>
        <div class="row g-3">
          <div class="col-md-2"><label class="info-label-sm">Số CT tính</label><input id="d-soct" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Thừa năm trước</label><input id="d-thua" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Tích lũy</label><input id="d-tichuy" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Định mức</label><input id="d-dinhmuc" type="text" class="form-control" disabled/></div>
          <div class="col-md-2"><label class="info-label-sm">Tổng cộng</label><input id="d-tongct" type="text" class="form-control fw-bold" disabled/></div>
          <div class="col-12"><label class="info-label-sm">Ghi chú của Giảng viên</label><textarea id="d-ghichu" class="form-control" rows="2" disabled></textarea></div>
        </div>
        <div id="d-admin-note-section"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
          <i class="fas fa-times me-1"></i>Đóng
        </button>
        <button type="button" class="btn btn-outline-dark" onclick="printDetail()">
          <i class="fas fa-print me-1"></i>In hồ sơ (PDF)
        </button>
        <button type="button" class="btn btn-success" onclick="openExcelPreview()">
          <i class="fas fa-file-excel me-1"></i>Xem &amp; Xuất Excel
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===== EXCEL PREVIEW  ===== -->
<div id="previewOverlay">
  <div class="preview-modal">
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="text-primary mb-0"><i class="fas fa-search me-2"></i>Xem trước bản in Excel — Mẫu số 2</h5>
      <button class="btn-close" onclick="closeExcelPreview()"></button>
    </div>
    <hr/>
    <div id="excelPreviewContent"></div>
    <div class="mt-4 d-flex justify-content-end gap-2">
      <button class="btn btn-secondary" onclick="closeExcelPreview()">Đóng</button>
      <button class="btn btn-success" style="background:#1d6f42;border:none" onclick="downloadExcelSingle()">
        <i class="fas fa-file-excel me-1"></i>Tải xuống (.xlsx)
      </button>
    </div>
  </div>
</div>

<!-- Vùng in ẩn -->
<div id="print-zone">
  <div style="display:flex;justify-content:space-between;margin-bottom:10px">
    <div style="text-align:center"><p style="text-transform:uppercase;margin:0;font-size:10pt">Trường Đại học Tiền Giang</p><p style="font-weight:bold;margin:0;text-decoration:underline;font-size:10pt">Phòng QLKHCN &amp; HTQT</p></div>
    <div style="text-align:center"><p style="font-weight:bold;margin:0;text-transform:uppercase;font-size:10pt">Cộng hòa xã hội chủ nghĩa Việt Nam</p><p style="font-weight:bold;margin:0;font-size:10pt">Độc lập - Tự do - Hạnh phúc</p><p style="margin:0">----------------</p></div>
  </div>
  <div style="text-align:center;margin:10px 0"><h2 style="font-size:15pt;font-weight:bold;margin-bottom:2px">PHIẾU XÁC NHẬN CÔNG TRÌNH NCKH</h2><p id="p-namhoc-label" style="margin:0">Năm học: ...</p></div>
  <div>
    <div class="section-title-print">I. Thông tin cá nhân &amp; Công trình</div>
    <table class="info-table">
      <tr><td class="label-print">Họ và tên:</td><td id="p-name" style="font-weight:bold"></td></tr>
      <tr><td class="label-print">Học vị / Chức vụ:</td><td id="p-job"></td></tr>
      <tr><td class="label-print">Tên sản phẩm NCKH:</td><td id="p-title" style="font-weight:bold;text-transform:uppercase"></td></tr>
      <tr><td class="label-print">Loại &amp; Cấp:</td><td><span id="p-type"></span> — (<span id="p-level"></span>)</td></tr>
      <tr><td class="label-print">Ngày công bố:</td><td id="p-date"></td></tr>
    </table>
    <div class="section-title-print">II. Chỉ số phân loại &amp; Định mức</div>
    <div style="display:flex;gap:20px">
      <table class="info-table" style="width:50%">
        <tr><td class="label-print" style="width:50%">Xếp loại:</td><td id="p-rank" style="font-weight:bold"></td></tr>
        <tr><td class="label-print">ISSN/ISBN:</td><td id="p-issn"></td></tr>
        <tr><td class="label-print">ISI/Scopus:</td><td id="p-isi-sco"></td></tr>
        <tr><td class="label-print">HĐGSNN:</td><td id="p-hdgsnn"></td></tr>
      </table>
      <table class="info-table" style="width:50%">
        <tr><td class="label-print" style="width:50%">Vai trò:</td><td id="p-role"></td></tr>
        <tr><td class="label-print">Tích lũy:</td><td id="p-accum"></td></tr>
        <tr><td class="label-print">Định mức:</td><td id="p-dinhmuc2"></td></tr>
        <tr><td class="label-print">Tổng cộng:</td><td id="p-total" style="font-weight:bold"></td></tr>
      </table>
    </div>
    <p style="margin-top:5px;font-size:11pt"><strong>Ghi chú:</strong> <span id="p-note"></span></p>
    <p id="p-admin-note-print" style="margin-top:5px;font-size:11pt"></p>
    <p style="margin-top:5px;font-size:11pt"><strong>Trạng thái:</strong> <span id="p-status"></span></p>
  </div>
  <div class="signature-section">
    <div class="signature-box"><p style="font-weight:bold;margin:0">Người lập biểu</p><div style="height:50px"></div><p style="font-weight:bold;margin:0" id="p-footer-name"></p></div>
    <div class="signature-box"><p style="font-weight:bold;margin:0">Trưởng đơn vị</p><div style="height:50px"></div><p style="margin:0">................................</p></div>
    <div class="signature-box"><p style="font-weight:bold;margin:0">Phòng QLKHCN&amp;HTQT</p><div style="height:50px"></div><p style="margin:0">................................</p></div>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
let currentDetailCT = null;

function openDetail(ct) {
  currentDetailCT = ct;
  const f = (id, val) => { const el = document.getElementById(id); if(el) el.value = val||''; };
  const ft = (id, val) => { const el = document.getElementById(id); if(el) el.value = val||''; };
  const hdMap = {tinh_diem:'Tính điểm',khong_tinh_diem:'Không tính điểm',chua_xac_dinh:'Chưa xác định'};

  f('d-hoten', ct.ho_ten || MY_NAME);
  f('d-chucvu', (ct.hoc_vi ? ct.hoc_vi+' ' : '') + (ct.chuc_vu || MY_CHUCVU));
  f('d-namhoc', ct.ten_nam_hoc);
  f('d-loai', ct.loai_san_pham);
  f('d-cap', ct.cap_quan_ly);
  f('d-ngay', ct.ngay_cong_bo ? ct.ngay_cong_bo.substr(0,10) : '');
  ft('d-ten', ct.ten_cong_trinh);
  f('d-donvi', ct.don_vi_cong_nhan);
  f('d-xeploai', ct.xe_p_loai);
  f('d-issn', ct.chi_so_issn);
  f('d-vaitro', ct.vai_tro);
  f('d-isi', ct.thuoc_isi == 1 ? 'Có' : 'Không');
  f('d-scopus', ct.thuoc_scopus == 1 ? 'Có' : 'Không');
  f('d-hdgsnn', hdMap[ct.danh_muc_hdgsnn] || ct.danh_muc_hdgsnn);
  f('d-soct', ct.so_cong_trinh);
  f('d-thua', ct.cong_trinh_thua);
  f('d-tichuy', ct.cong_trinh_tich_luy);
  f('d-dinhmuc', ct.dinh_muc);
  f('d-tongct', ct.tong_cong_trinh);
  ft('d-ghichu', ct.ghi_chu);

  const banner = document.getElementById('detail-status-banner');
  if (ct.trang_thai === 'da_duyet')
    banner.innerHTML = `<div class="alert alert-success d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-check-circle fa-lg"></i><div><strong>Đã phê duyệt</strong> — Công trình đã được Phòng QLKHCN xác nhận hợp lệ.</div></div>`;
  else if (ct.trang_thai === 'tu_choi')
    banner.innerHTML = `<div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-times-circle fa-lg"></i><div><strong>Từ chối</strong> — Lý do: ${ct.ly_do_tu_choi||'(không có)'}</div></div>`;
  else
    banner.innerHTML = `<div class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-hourglass-half fa-lg"></i><div><strong>Đang chờ xét duyệt</strong> — Phòng QLKHCN chưa xử lý.</div></div>`;

  const adminSec = document.getElementById('d-admin-note-section');
  if (ct.admin_ghi_chu) {
    adminSec.innerHTML = `<div class="section-title-modal"><i class="fas fa-comment-dots me-2"></i>4. NHẬN XÉT PHÒNG QLKHCN</div>
      <div class="alert alert-light border" style="font-size:.9rem">${ct.admin_ghi_chu}</div>`;
  } else { adminSec.innerHTML = ''; }

  new bootstrap.Modal(document.getElementById('detailModal')).show();
}

async function xoaCT(id) {
  confirmAction('Xóa công trình này? Hành động không thể hoàn tác.', async () => {
    const res = await postData('danhsachcongtrinh.php', { action: 'xoa', id });
    if (res.success) { showToast(res.message); setTimeout(() => location.reload(), 1200); }
    else showToast(res.message, 'error');
  });
}

// ===== Mở Preview Excel 1 công trình =====
function openExcelPreview() {
  if (!currentDetailCT) return;
  const ct = currentDetailCT;
  const isiVal    = ct.thuoc_isi == 1 ? 'X' : 'K';
  const scopusVal = ct.thuoc_scopus == 1 ? 'X' : 'K';
  const hdPlus    = ct.danh_muc_hdgsnn === 'tinh_diem' ? 'X' : '-';
  const hdMinus   = ct.danh_muc_hdgsnn === 'khong_tinh_diem' ? 'X' : '-';
  const namhocLabel = (ct.ten_nam_hoc||'').replace('-',' - ');
  const hoTen = ct.ho_ten || MY_NAME;
  const chucVu = (ct.hoc_vi ? ct.hoc_vi+' ' : '') + (ct.chuc_vu || MY_CHUCVU);

  document.getElementById('excelPreviewContent').innerHTML = `
    <table class="excel-table-preview">
      <tr>
        <td colspan="5" style="border:none;text-align:left;font-weight:bold;font-size:11px">TRƯỜNG ĐẠI HỌC TIỀN GIANG</td>
        <td colspan="9" style="border:none;text-align:center;font-weight:bold;font-size:11px">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</td>
      </tr>
      <tr>
        <td colspan="5" style="border:none;text-align:left;font-size:11px">PHÒNG QLKHCN&amp;HTQT</td>
        <td colspan="9" style="border:none;text-align:center;font-size:11px">Độc lập - Tự do - Hạnh phúc</td>
      </tr>
      <tr><td colspan="14" style="border:none;text-align:center;font-size:11px">---o0o---</td></tr>
      <tr><td colspan="14" style="border:none;text-align:center;font-weight:bold;font-size:14px">
        BẢNG THỐNG KÊ CÔNG TRÌNH NGHIÊN CỨU KHOA HỌC NĂM HỌC ${namhocLabel}
      </td></tr>
      <thead><tr style="background:#f1f1f1">
        <th>TT</th><th>Họ và tên</th><th>Học vị/Chức vụ</th><th>Loại SP</th><th>Cấp</th>
        <th style="min-width:180px">Tên sản phẩm NCKH</th><th>Ngày</th><th>Xếp loại</th>
        <th>Đơn vị CN</th><th>ISSN/ISBN</th><th>ISI</th><th>SCO</th><th>HĐ+</th><th>HĐ-</th>
        <th>Vai trò</th><th>Số CT</th><th>Thừa</th><th>Tích lũy</th><th>Định mức</th><th>Tổng</th><th>Ghi chú</th>
      </tr></thead>
      <tbody><tr>
        <td>1</td>
        <td>${hoTen}</td>
        <td>${chucVu}</td>
        <td>${ct.loai_san_pham||''}</td>
        <td>${ct.cap_quan_ly||''}</td>
        <td class="left" style="min-width:180px">${ct.ten_cong_trinh}</td>
        <td>${ct.ngay_cong_bo ? ct.ngay_cong_bo.substr(0,10) : ''}</td>
        <td>${ct.xe_p_loai||''}</td>
        <td>${ct.don_vi_cong_nhan||''}</td>
        <td>${ct.chi_so_issn||''}</td>
        <td>${isiVal}</td><td>${scopusVal}</td>
        <td>${hdPlus}</td><td>${hdMinus}</td>
        <td>${ct.vai_tro||''}</td>
        <td>${ct.so_cong_trinh||0}</td>
        <td>${ct.cong_trinh_thua||0}</td>
        <td>${ct.cong_trinh_tich_luy||0}</td>
        <td>${ct.dinh_muc||0}</td>
        <td>${ct.tong_cong_trinh||0}</td>
        <td>${ct.ghi_chu||''}</td>
      </tr></tbody>
    </table>
    <div class="d-flex justify-content-between mt-4 text-center fw-bold" style="font-family:'Times New Roman';font-size:12px">
      <div>Người lập biểu<br/><br/><br/><br/>${hoTen}</div>
      <div>Trưởng đơn vị<br/><br/><br/><br/>................</div>
      <div>Phòng QLKHCN&amp;HTQT<br/><br/><br/><br/>................</div>
    </div>`;
  document.getElementById('previewOverlay').style.display = 'flex';
}

function closeExcelPreview() {
  document.getElementById('previewOverlay').style.display = 'none';
}

// ===== Download Excel 1 công trình (Mẫu số 2) =====
function downloadExcelSingle() {
  if (!currentDetailCT) return;
  const ct = currentDetailCT;
  const hoTen = ct.ho_ten || MY_NAME;
  let fileName = prompt('Nhập tên file:',
    `NCKH_${hoTen.replace(/\s+/g,'_')}_${ct.ten_nam_hoc||''}`);
  if (!fileName) return;
  _buildAndDownload([ct], hoTen, fileName);
}

// ===== Xuất Excel tổng hợp cá nhân (Mẫu số 2 - tất cả CT hiện tại) =====
function exportExcelMe() {
  if (!MY_CT_DATA || MY_CT_DATA.length === 0) { alert('Không có dữ liệu để xuất!'); return; }
  const year = MY_YEAR_FILTER;
  let fileName = prompt('Nhập tên file:',
    `NCKH_${MY_NAME.replace(/\s+/g,'_')}_${year === 'all' ? 'TatCa' : year}`);
  if (!fileName) return;
  _buildAndDownload(MY_CT_DATA, MY_NAME, fileName);
}

function _buildAndDownload(list, hoTen, fileName) {
  const wb = XLSX.utils.book_new();
  const fontTimes = { name: 'Times New Roman', sz: 11 };
  const borderThin = { top:{style:'thin'}, bottom:{style:'thin'}, left:{style:'thin'}, right:{style:'thin'} };
  const headerStyle = {
    font: {...fontTimes, bold:true},
    alignment: {horizontal:'center', vertical:'center', wrapText:true},
    fill: {fgColor:{rgb:'D9D9D9'}}, border: borderThin
  };
  const dataStyle = {
    font: fontTimes,
    alignment: {horizontal:'center', vertical:'center', wrapText:true},
    border: borderThin
  };
  const dataStyleLeft = { ...dataStyle, alignment:{...dataStyle.alignment, horizontal:'left'} };
  const years = [...new Set(list.map(d => d.ten_nam_hoc).filter(Boolean))];
  const namhocLabel = years.length === 1 ? years[0].replace('-',' - ') : 'TẤT CẢ NĂM HỌC';
  const hdMap = {tinh_diem:'Tính điểm',khong_tinh_diem:'Không tính điểm',chua_xac_dinh:'Chưa xác định'};

  const ws_data = [
    ['TRƯỜNG ĐẠI HỌC TIỀN GIANG','','','','','','','','','CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM'],
    ['PHÒNG QLKHCN&HTQT','','','','','','','','','Độc lập - Tự do - Hạnh phúc'],
    ['','','','','','','','','','---o0o---'],
    [''],
    [`BẢNG THỐNG KÊ CÔNG TRÌNH NGHIÊN CỨU KHOA HỌC NĂM HỌC ${namhocLabel}`],
    [''],
    ['TT','Họ và tên','Học vị/Chức vụ','Loại SP','Cấp','Tên sản phẩm NCKH',
     'Ngày công bố','Xếp loại','Đơn vị CN','ISSN/ISBN','ISI','SCO','HĐ+','HĐ-',
     'Vai trò','Số CT','Thừa','Tích lũy','Định mức','Tổng','Ghi chú'],
    ...list.map((d,i) => [
      i+1,
      d.ho_ten || MY_NAME,
      (d.hoc_vi ? d.hoc_vi+' ' : '') + (d.chuc_vu || MY_CHUCVU),
      d.loai_san_pham||'',
      d.cap_quan_ly||'',
      d.ten_cong_trinh,
      d.ngay_cong_bo ? d.ngay_cong_bo.substr(0,10) : '',
      d.xe_p_loai||'',
      d.don_vi_cong_nhan||'',
      d.chi_so_issn||'',
      d.thuoc_isi==1?'X':'K',
      d.thuoc_scopus==1?'X':'K',
      d.danh_muc_hdgsnn==='tinh_diem'?'X':'-',
      d.danh_muc_hdgsnn==='khong_tinh_diem'?'X':'-',
      d.vai_tro||'',
      d.so_cong_trinh||0,
      d.cong_trinh_thua||0,
      d.cong_trinh_tich_luy||0,
      d.dinh_muc||0,
      d.tong_cong_trinh||0,
      d.ghi_chu||''
    ]),
    [''],
    ['','Người lập biểu','','','Trưởng đơn vị','','','','','Phòng QLKHCN&HTQT'],
    ['','(Ký và ghi rõ họ tên)','','','(Ký và ghi rõ họ tên)','','','','','(Ký và ghi rõ họ tên)'],
    [''],[''],[''],
    ['',hoTen,'','','...........................','','','','','...........................'],
  ];

  const ws = XLSX.utils.aoa_to_sheet(ws_data);
  ws['!cols'] = [
    {wch:4},{wch:22},{wch:18},{wch:20},{wch:18},{wch:45},{wch:12},{wch:8},
    {wch:18},{wch:14},{wch:5},{wch:5},{wch:5},{wch:5},{wch:20},{wch:6},
    {wch:6},{wch:6},{wch:6},{wch:6},{wch:15}
  ];
  const LC = 20;
  ws['!merges'] = [
    {s:{r:0,c:0},e:{r:0,c:3}},
    {s:{r:1,c:0},e:{r:1,c:3}},
    {s:{r:0,c:9},e:{r:0,c:LC}},
    {s:{r:1,c:9},e:{r:1,c:LC}},
    {s:{r:2,c:9},e:{r:2,c:LC}},
    {s:{r:4,c:0},e:{r:4,c:LC}},
  ];
  const dataStart = 7;
  const dataEnd   = 7 + list.length - 1;
  const range = XLSX.utils.decode_range(ws['!ref']);
  for (let R = range.s.r; R <= range.e.r; R++) {
    for (let C = range.s.c; C <= range.e.c; C++) {
      const addr = XLSX.utils.encode_cell({r:R, c:C});
      if (!ws[addr]) continue;
      ws[addr].s = { font: fontTimes };
      if (R === 6) ws[addr].s = headerStyle;
      if (R >= dataStart && R <= dataEnd)
        ws[addr].s = (C === 5) ? dataStyleLeft : dataStyle;
      if (R === 4)
        ws[addr].s = { font:{...fontTimes,sz:14,bold:true}, alignment:{horizontal:'center'} };
    }
  }
  ['A1','A2','J1','J2','J3'].forEach(k => {
    if (ws[k]) ws[k].s = { font:{...fontTimes, bold: k!=='J3'}, alignment:{horizontal: k<'J'?'left':'center'} };
  });
  XLSX.utils.book_append_sheet(wb, ws, 'NCKH_CaNhan');
  XLSX.writeFile(wb, fileName + '.xlsx');
}

// ===== Print detail =====
function printDetail() {
  if (!currentDetailCT) return;
  const ct = currentDetailCT;
  const hoTen = ct.ho_ten || MY_NAME;
  document.getElementById('p-name').innerText = hoTen;
  document.getElementById('p-footer-name').innerText = hoTen;
  document.getElementById('p-job').innerText = (ct.hoc_vi||'') + ' ' + (ct.chuc_vu || MY_CHUCVU);
  document.getElementById('p-title').innerText = ct.ten_cong_trinh;
  document.getElementById('p-type').innerText = ct.loai_san_pham||'';
  document.getElementById('p-level').innerText = ct.cap_quan_ly||'';
  document.getElementById('p-date').innerText = ct.ngay_cong_bo ? ct.ngay_cong_bo.substr(0,10) : '--';
  document.getElementById('p-rank').innerText = ct.xe_p_loai||'--';
  document.getElementById('p-issn').innerText = ct.chi_so_issn||'—';
  document.getElementById('p-isi-sco').innerText = (ct.thuoc_isi==1?'Có':'Không') + ' / ' + (ct.thuoc_scopus==1?'Có':'Không');
  const hdMap = {tinh_diem:'Tính điểm',khong_tinh_diem:'Không tính điểm',chua_xac_dinh:'Chưa xác định'};
  document.getElementById('p-hdgsnn').innerText = hdMap[ct.danh_muc_hdgsnn]||ct.danh_muc_hdgsnn;
  document.getElementById('p-role').innerText = ct.vai_tro||'';
  document.getElementById('p-accum').innerText = ct.cong_trinh_tich_luy||0;
  document.getElementById('p-dinhmuc2').innerText = ct.dinh_muc||0;
  document.getElementById('p-total').innerText = ct.tong_cong_trinh||0;
  document.getElementById('p-note').innerText = ct.ghi_chu||'';
  document.getElementById('p-namhoc-label').innerText = 'Năm học: ' + (ct.ten_nam_hoc||'');
  document.getElementById('p-admin-note-print').innerHTML = ct.admin_ghi_chu
    ? `<strong>Nhận xét Phòng QLKHCN:</strong> ${ct.admin_ghi_chu}` : '';
  document.getElementById('p-status').innerText =
    ct.trang_thai === 'da_duyet' ? 'ĐÃ PHÊ DUYỆT' :
    ct.trang_thai === 'tu_choi'  ? 'TỪ CHỐI' : 'CHỜ DUYỆT';
  window.print();
}
</script>
JS;

// Inject data
$ctJson    = json_encode($list, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$myName    = json_encode($currentUser['ho_ten'] ?? '', JSON_UNESCAPED_UNICODE);
$myChucvu  = json_encode(($currentUser['hoc_vi'] ?? '').' '.($currentUser['chuc_vu'] ?? ''), JSON_UNESCAPED_UNICODE);
$myYear    = json_encode($filter_year);
$extra_script .= "<script>
const MY_CT_DATA = $ctJson;
const MY_NAME = $myName;
const MY_CHUCVU = $myChucvu;
const MY_YEAR_FILTER = $myYear;
</script>";

require_once '../includes/gv_layout_end.php'; ?>
