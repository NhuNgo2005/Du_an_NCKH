<?php
// admin/duyet_congtrinh.php - Phê duyệt công trình NCKH
require_once '../includes/config.php';
$db = getDB();
// ---- AJAX xử lý duyệt/từ chối/lưu ghi chú ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id     = intval($_POST['id'] ?? 0);

    if ($action === 'duyet') {
        $ghi_chu = trim($_POST['admin_ghi_chu'] ?? '');
        $db->prepare("UPDATE cong_trinh SET trang_thai='da_duyet', admin_ghi_chu=?, admin_duyet_id=?, ngay_duyet=NOW() WHERE id=?")
           ->execute([$ghi_chu, $_SESSION['user_id'], $id]);
        jsonResponse(true, 'Đã phê duyệt công trình!');
    }
    if ($action === 'tu_choi') {
        $ly_do   = trim($_POST['ly_do'] ?? '');
        $ghi_chu = trim($_POST['admin_ghi_chu'] ?? '');
        if (!$ly_do) jsonResponse(false, 'Vui lòng nhập lý do từ chối.');
        $db->prepare("UPDATE cong_trinh SET trang_thai='tu_choi', ly_do_tu_choi=?, admin_ghi_chu=?, admin_duyet_id=?, ngay_duyet=NOW() WHERE id=?")
           ->execute([$ly_do, $ghi_chu, $_SESSION['user_id'], $id]);
        jsonResponse(true, 'Đã từ chối công trình.');
    }
    if ($action === 'huy_duyet') {
        $db->prepare("UPDATE cong_trinh SET trang_thai='da_gui', ly_do_tu_choi=NULL, admin_duyet_id=NULL, ngay_duyet=NULL WHERE id=?")
           ->execute([$id]);
        jsonResponse(true, 'Đã hủy phê duyệt, trả về trạng thái chờ.');
    }
    if ($action === 'xoa') {
        $db->prepare("DELETE FROM cong_trinh WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Đã xóa công trình.');
    }
}
$page_title = 'Phê duyệt công trình NCKH';
require_once '../includes/admin_layout.php';
// ---- Lấy danh sách----
$filter_status = $_GET['status'] ?? 'all';
$filter_year   = $_GET['year']   ?? 'all';
$search        = clean($_GET['q'] ?? '');

$sql = "SELECT ct.*, nd.ho_ten, nd.chuc_vu, nd.hoc_vi, dv.ten_don_vi, nh.ten_nam_hoc
        FROM cong_trinh ct
        JOIN nguoi_dung nd ON ct.nguoi_dung_id = nd.id
        LEFT JOIN don_vi dv ON nd.don_vi_id = dv.id
        LEFT JOIN nam_hoc nh ON ct.nam_hoc_id = nh.id
        WHERE dv.ma_don_vi = 'KHOA_KT'";
$params = [];

if ($filter_status !== 'all') { $sql .= " AND ct.trang_thai = ?"; $params[] = $filter_status; }
if ($filter_year   !== 'all') { $sql .= " AND nh.ten_nam_hoc = ?"; $params[] = $filter_year; }
if ($search) {
    $sql .= " AND (ct.ten_cong_trinh LIKE ? OR nd.ho_ten LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
$sql .= " ORDER BY FIELD(ct.trang_thai,'da_gui','tu_choi','da_duyet'), ct.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$congtrinhs = $stmt->fetchAll();

$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();

$total     = count($congtrinhs);
$cho_duyet = count(array_filter($congtrinhs, fn($r) => $r['trang_thai'] === 'da_gui'));
$da_duyet  = count(array_filter($congtrinhs, fn($r) => $r['trang_thai'] === 'da_duyet'));
$tu_choi   = count(array_filter($congtrinhs, fn($r) => $r['trang_thai'] === 'tu_choi'));
?>

<!-- CSS-->
<style>
.badge-wait    { background:#fef3c7;color:#92400e;border:1px solid #fcd34d;padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;white-space:nowrap; }
.badge-approve { background:#d1fae5;color:#065f46;border:1px solid #34d399;padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;white-space:nowrap; }
.badge-reject  { background:#fee2e2;color:#991b1b;border:1px solid #f87171;padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;white-space:nowrap; }
.modal-header-dct { background:linear-gradient(135deg,#2c3e50,#3498db);color:#fff; }
.section-title-modal {
  background:#f1f5f9;padding:7px 14px;font-weight:700;border-left:4px solid #05578e;
  margin:18px 0 13px;color:#05578e;font-size:.88rem;border-radius:0 5px 5px 0;
}
.info-label-sm { font-size:.75rem;color:#64748b;margin-bottom:3px;font-weight:600;text-transform:uppercase;display:block; }
.form-control:disabled,.form-select:disabled { background:#f8fafc!important;border:1px solid #e2e8f0!important;color:#1e293b;opacity:1; }
/* Excel*/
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
/* Print zone */
@media print {
  body { background:#fff!important; }
  #print-zone, #print-zone * { visibility:visible; }
  body * { visibility:hidden; }
  #print-zone { position:fixed;inset:0;background:#fff;padding:15mm 20mm;font-family:'Times New Roman',serif;font-size:11pt;visibility:visible; }
  @page { size:A4;margin:15mm; }
}
#print-zone { display:none; }
.print-header { display:flex;justify-content:space-between;margin-bottom:10px; }
.print-title { text-align:center;margin:10px 0; }
.print-title h2 { font-size:15pt;font-weight:bold;margin-bottom:2px; }
.info-table { width:100%;border-collapse:collapse;margin-bottom:10px; }
.info-table td { padding:4px 2px;vertical-align:top;border-bottom:1px dotted #ccc; }
.label-print { font-weight:bold;width:32%; }
.section-title-print { border-left:4px solid #000;padding-left:8px;font-weight:bold;text-transform:uppercase;margin:10px 0;font-size:11pt;background:#f9f9f9; }
.signature-section { margin-top:20px;display:grid;grid-template-columns:1fr 1fr 1fr;text-align:center; }
.signature-box { display:flex;flex-direction:column;justify-content:space-between;height:120px; }
</style>

<div class="page-header">
  <h3><i class="fas fa-tasks me-2 text-primary"></i>Phê duyệt công trình NCKH – Khoa KT&CN</h3>
  <p>Kiểm duyệt công trình NCKH của giảng viên Khoa Kỹ thuật &amp; Công nghệ</p>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-3">
  <?php $statCards = [
    ['Tổng CT','#eff6ff','#1d4ed8','fa-copy',$total],
    ['Chờ duyệt','#fff7ed','#c2410c','fa-hourglass-half',$cho_duyet],
    ['Đã duyệt','#f0fdf4','#16a34a','fa-check-double',$da_duyet],
    ['Từ chối','#fef2f2','#dc2626','fa-times-circle',$tu_choi],
  ]; foreach ($statCards as [$lbl,$bg,$clr,$ico,$val]): ?>
  <div class="col-md-3">
    <div class="stat-mini">
      <div class="ico" style="background:<?=$bg?>;color:<?=$clr?>"><i class="fas <?=$ico?>"></i></div>
      <div><div class="val" style="color:<?=$clr?>"><?=$val?></div><div class="lbl"><?=$lbl?></div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Filter + Xuất tổng hợp -->
<div class="admin-card mb-3">
  <div class="card-body-tgu py-3">
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
      <div style="position:relative">
        <input type="text" name="q" class="form-control" placeholder="Tìm tên công trình, GV..."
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
      <button type="submit" class="btn-tgu" style="padding:8px 16px">Lọc</button>
      <?php if ($search || $filter_status!=='all' || $filter_year!=='all'): ?>
        <a href="duyet_congtrinh.php" class="btn btn-light btn-sm" style="border-radius:8px">Xóa lọc</a>
      <?php endif; ?>
      <button type="button" class="btn btn-success btn-sm ms-auto"
              onclick="exportExcelAll()" style="padding:8px 14px">
        <i class="fas fa-file-excel me-1"></i>Xuất tổng hợp Excel (Mẫu số 1)
      </button>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:35%">Tên công trình</th>
          <th>Giảng viên</th>
          <th>Loại SP</th>
          <th>Năm học</th>
          <th>Trạng thái</th>
          <th>Ngày gửi</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($congtrinhs as $ct): ?>
        <tr>
          <td>
            <div class="fw-bold" style="font-size:.88rem;line-height:1.4">
              <?=htmlspecialchars(mb_strimwidth($ct['ten_cong_trinh'],0,80,'...'))?>
            </div>
            <?php if ($ct['trang_thai']==='tu_choi' && $ct['ly_do_tu_choi']): ?>
            <div class="small text-danger mt-1"><i class="fas fa-comment-alt me-1"></i>
              <?=htmlspecialchars(mb_strimwidth($ct['ly_do_tu_choi'],0,60,'...'))?>
            </div>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:600;font-size:.87rem"><?=htmlspecialchars($ct['ho_ten'])?></div>
            <div class="small text-muted"><?=htmlspecialchars($ct['ten_don_vi']??'')?></div>
          </td>
          <td class="small text-muted" style="max-width:120px">
            <div class="text-truncate"><?=htmlspecialchars($ct['loai_san_pham']??'--')?></div>
          </td>
          <td class="small"><?=htmlspecialchars($ct['ten_nam_hoc']??'--')?></td>
          <td><?=statusBadge($ct['trang_thai'])?></td>
          <td class="text-muted small"><?=formatDate($ct['created_at'])?></td>
          <td class="text-end" style="white-space:nowrap">
            <?php if ($ct['trang_thai']==='da_gui'): ?>
            <button class="btn-icon-sm success" title="Phê duyệt nhanh" onclick="duyetNhanh(<?=$ct['id']?>)"><i class="fas fa-check"></i></button>
            <button class="btn-icon-sm danger"  title="Từ chối nhanh" onclick="openRejectQuick(<?=$ct['id']?>)"><i class="fas fa-times"></i></button>
            <?php elseif ($ct['trang_thai']==='da_duyet'): ?>
            <button class="btn-icon-sm" title="Hủy duyệt" onclick="huyDuyet(<?=$ct['id']?>)"><i class="fas fa-undo"></i></button>
            <?php endif; ?>
            <button class="btn-icon-sm" title="Xem & Phê duyệt"
                    onclick='openReview(<?=json_encode($ct, JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>
              <i class="fas fa-search"></i>
            </button>
            <button class="btn-icon-sm danger" title="Xóa" onclick="xoaCT(<?=$ct['id']?>)"><i class="fas fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($congtrinhs)): ?>
        <tr><td colspan="7" class="text-center py-5 text-muted">
          <i class="fas fa-inbox fa-2x d-block mb-2"></i>Không có công trình nào
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== XEM + DUYỆT đầy đủ thông tin ===== -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header modal-header-dct">
        <div>
          <h6 class="modal-title fw-bold mb-0">
            <i class="fas fa-file-alt me-2"></i>XEM XÉT &amp; PHÊ DUYỆT CÔNG TRÌNH
          </h6>
          <small style="opacity:.75">Phòng QLKHCN&amp;HTQT — Trường Đại học Tiền Giang</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div id="current-status-banner"></div>

        <div class="section-title-modal mt-0"><i class="fas fa-user me-2"></i>1. THÔNG TIN CHUNG</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="info-label-sm">Họ và tên</label>
            <input id="r-hoten" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Học vị / Chức vụ</label>
            <input id="r-chucvu" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Đơn vị</label>
            <input id="r-donvi-gv" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Năm học</label>
            <input id="r-namhoc" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Loại sản phẩm</label>
            <input id="r-loai" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Cấp quản lý</label>
            <input id="r-cap" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-4">
            <label class="info-label-sm">Ngày công bố / Nghiệm thu</label>
            <input id="r-ngay" type="text" class="form-control" disabled/>
          </div>
          <div class="col-12">
            <label class="info-label-sm">Tên sản phẩm NCKH</label>
            <textarea id="r-ten" class="form-control" rows="2" disabled></textarea>
          </div>
        </div>

        <div class="section-title-modal"><i class="fas fa-microscope me-2"></i>2. CHỈ SỐ VÀ PHÂN LOẠI</div>
        <div class="row g-3">
          <div class="col-md-5">
            <label class="info-label-sm">Đơn vị công nhận / Tên tạp chí</label>
            <input id="r-donvi" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Xếp loại</label>
            <input id="r-xeploai" type="text" class="form-control text-center fw-bold" disabled/>
          </div>
          <div class="col-md-3">
            <label class="info-label-sm">ISSN / ISBN</label>
            <input id="r-issn" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Vai trò</label>
            <input id="r-vaitro" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-3">
            <label class="info-label-sm">Danh mục ISI</label>
            <input id="r-isi" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-3">
            <label class="info-label-sm">Danh mục SCOPUS</label>
            <input id="r-scopus" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-6">
            <label class="info-label-sm">Danh mục HĐGSNN</label>
            <input id="r-hdgsnn" type="text" class="form-control" disabled/>
          </div>
        </div>

        <div class="section-title-modal"><i class="fas fa-calculator me-2"></i>3. ĐỊNH MỨC VÀ TÍCH LŨY</div>
        <div class="row g-3">
          <div class="col-md-2">
            <label class="info-label-sm">Số CT tính</label>
            <input id="r-soct" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Thừa năm trước</label>
            <input id="r-thua" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Tích lũy</label>
            <input id="r-tichuy" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Định mức</label>
            <input id="r-dinhmuc" type="text" class="form-control" disabled/>
          </div>
          <div class="col-md-2">
            <label class="info-label-sm">Tổng cộng</label>
            <input id="r-tongct" type="text" class="form-control fw-bold" disabled/>
          </div>
          <div class="col-12">
            <label class="info-label-sm">Ghi chú của Giảng viên</label>
            <textarea id="r-ghichu" class="form-control" rows="2" disabled></textarea>
          </div>
        </div>

        <div class="section-title-modal"><i class="fas fa-comment-dots me-2"></i>4. NHẬN XÉT &amp; QUYẾT ĐỊNH</div>
        <div class="mb-2">
          <label class="info-label-sm">Nhận xét / Ghi chú của Phòng QLKHCN</label>
          <textarea id="r-adminnote" class="form-control" rows="3"
                    placeholder="Nhập nhận xét, yêu cầu bổ sung, hoặc lý do từ chối..."></textarea>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
          <i class="fas fa-times me-1"></i>Đóng
        </button>
        <button type="button" class="btn btn-outline-dark" onclick="printItem()">
          <i class="fas fa-print me-1"></i>In hồ sơ (PDF)
        </button>
        <button type="button" class="btn btn-outline-success" onclick="openExcelPreview()">
          <i class="fas fa-file-excel me-1"></i>Xem &amp; Xuất Excel
        </button>
        <button type="button" class="btn btn-danger px-3" onclick="doAction('tu_choi')">
          <i class="fas fa-times me-1"></i>Từ chối
        </button>
        <button type="button" class="btn btn-success px-4" onclick="doAction('duyet')">
          <i class="fas fa-check me-1"></i>Phê duyệt
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal từ chối-->
<div class="modal fade" id="rejectQuickModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px">
      <div class="modal-header modal-header-tgu">
        <h6 class="modal-title fw-bold"><i class="fas fa-times-circle me-2"></i>Từ chối công trình</h6>
        <button class="btn-close" data-bs-dismiss="modal" style="filter:brightness(0) invert(1)"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" id="reject-quick-id"/>
        <label class="form-label">Lý do từ chối <span class="text-danger">*</span></label>
        <textarea class="form-control" id="reject-quick-reason" rows="4"
                  placeholder="Nhập lý do từ chối để giảng viên biết và chỉnh sửa..."></textarea>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
        <button class="btn btn-danger" onclick="submitRejectQuick()">
          <i class="fas fa-times me-1"></i>Xác nhận từ chối
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===== EXCEL PREVIEW OVERLAY ===== -->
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
      <button class="btn btn-success" style="background:#1d6f42;border:none" onclick="downloadExcel()">
        <i class="fas fa-file-excel me-1"></i>Tải xuống (.xlsx)
      </button>
    </div>
  </div>
</div>

<!--in ẩn -->
<div id="print-zone">
  <div class="print-header">
    <div style="text-align:center">
      <p style="text-transform:uppercase;margin:0;font-size:10pt">Trường Đại học Tiền Giang</p>
      <p style="font-weight:bold;margin:0;text-decoration:underline;font-size:10pt">Phòng QLKHCN &amp; HTQT</p>
    </div>
    <div style="text-align:center">
      <p style="font-weight:bold;margin:0;text-transform:uppercase;font-size:10pt">Cộng hòa xã hội chủ nghĩa Việt Nam</p>
      <p style="font-weight:bold;margin:0;font-size:10pt">Độc lập - Tự do - Hạnh phúc</p>
      <p style="margin:0">----------------</p>
    </div>
  </div>
  <div class="print-title">
    <h2>PHIẾU XÁC NHẬN CÔNG TRÌNH NCKH</h2>
    <p id="p-namhoc-label" style="margin:0">Năm học: ...</p>
  </div>
  <div>
    <div class="section-title-print">I. Thông tin cá nhân &amp; Công trình</div>
    <table class="info-table">
      <tr><td class="label-print">Họ và tên viên chức:</td><td id="p-name" style="font-weight:bold"></td></tr>
      <tr><td class="label-print">Học vị / Chức vụ:</td><td id="p-job"></td></tr>
      <tr><td class="label-print">Tên sản phẩm NCKH:</td><td id="p-title" style="font-weight:bold;text-transform:uppercase"></td></tr>
      <tr><td class="label-print">Loại &amp; Cấp quản lý:</td><td><span id="p-type"></span> — (<span id="p-level"></span>)</td></tr>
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
        <tr><td class="label-print">Định mức:</td><td id="p-dinhmuc"></td></tr>
        <tr><td class="label-print">Tổng cộng:</td><td id="p-total" style="font-weight:bold"></td></tr>
      </table>
    </div>
    <p style="margin-top:5px;font-size:11pt"><strong>Ghi chú:</strong> <span id="p-note"></span></p>
    <p id="p-admin-note-section" style="margin-top:5px;font-size:11pt"></p>
    <p style="margin-top:5px;font-size:11pt"><strong>Trạng thái:</strong> <span id="p-status"></span></p>
  </div>
  <div class="signature-section">
    <div class="signature-box">
      <p style="font-weight:bold;margin:0">Người lập biểu</p>
      <div style="height:50px"></div>
      <p style="font-weight:bold;margin:0" id="p-footer-name"></p>
    </div>
    <div class="signature-box">
      <p style="font-weight:bold;margin:0">Trưởng đơn vị</p>
      <div style="height:50px"></div>
      <p style="margin:0">................................</p>
    </div>
    <div class="signature-box">
      <p style="font-weight:bold;margin:0">Phòng QLKHCN&amp;HTQT</p>
      <div style="height:50px"></div>
      <p style="margin:0">................................</p>
    </div>
  </div>
</div>

<?php
$extra_script = <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
let currentCT = null;

// ===== Mở modal xem chi tiết =====
function openReview(ct) {
  currentCT = ct;
  const f = (id, val) => { const el = document.getElementById(id); if(el) el.value = val||''; };
  const ft = (id, val) => { const el = document.getElementById(id); if(el) el.value = val||''; };
  f('r-hoten', ct.ho_ten);
  f('r-chucvu', (ct.hoc_vi ? ct.hoc_vi + ' ' : '') + (ct.chuc_vu || ''));
  f('r-donvi-gv', ct.ten_don_vi);
  f('r-namhoc', ct.ten_nam_hoc);
  f('r-loai', ct.loai_san_pham);
  f('r-cap', ct.cap_quan_ly);
  f('r-ngay', ct.ngay_cong_bo ? ct.ngay_cong_bo.substr(0,10) : '');
  ft('r-ten', ct.ten_cong_trinh);
  f('r-donvi', ct.don_vi_cong_nhan);
  f('r-xeploai', ct.xe_p_loai);
  f('r-issn', ct.chi_so_issn);
  f('r-vaitro', ct.vai_tro);
  f('r-isi', ct.thuoc_isi == 1 ? 'Có' : 'Không');
  f('r-scopus', ct.thuoc_scopus == 1 ? 'Có' : 'Không');
  const hdMap = {tinh_diem:'Tính điểm', khong_tinh_diem:'Không tính điểm', chua_xac_dinh:'Chưa xác định'};
  f('r-hdgsnn', hdMap[ct.danh_muc_hdgsnn] || ct.danh_muc_hdgsnn);
  f('r-soct', ct.so_cong_trinh);
  f('r-thua', ct.cong_trinh_thua);
  f('r-tichuy', ct.cong_trinh_tich_luy);
  f('r-dinhmuc', ct.dinh_muc);
  f('r-tongct', ct.tong_cong_trinh);
  ft('r-ghichu', ct.ghi_chu);
  ft('r-adminnote', ct.admin_ghi_chu || (ct.ly_do_tu_choi ? ct.ly_do_tu_choi : ''));

  const banner = document.getElementById('current-status-banner');
  if (ct.trang_thai === 'da_duyet')
    banner.innerHTML = `<div class="alert alert-success d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-check-circle fa-lg"></i><div><strong>Đã phê duyệt</strong> — Công trình đã được xác nhận hợp lệ.</div></div>`;
  else if (ct.trang_thai === 'tu_choi')
    banner.innerHTML = `<div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-times-circle fa-lg"></i><div><strong>Đã từ chối</strong> — Lý do: ${ct.ly_do_tu_choi||'(không có)'}</div></div>`;
  else
    banner.innerHTML = `<div class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-3"><i class="fas fa-hourglass-half fa-lg"></i><div><strong>Đang chờ xét duyệt</strong> — Vui lòng xem xét và đưa ra quyết định.</div></div>`;

  new bootstrap.Modal(document.getElementById('reviewModal')).show();
}

//===== Phê duyệt / Từ chối từ modal ======
async function doAction(action) {
  if (!currentCT) return;
  const note = document.getElementById('r-adminnote').value.trim();
  if (action === 'tu_choi' && !note) { showToast('Vui lòng nhập lý do từ chối vào ô Nhận xét!', 'error'); return; }
  const label = action === 'duyet' ? 'PHÊ DUYỆT' : 'TỪ CHỐI';
  confirmAction(`Xác nhận ${label} công trình này?`, async () => {
    const data = { action, id: currentCT.id, admin_ghi_chu: note };
    if (action === 'tu_choi') data.ly_do = note;
    const res = await postData('duyet_congtrinh.php', data);
    if (res.success) {
      bootstrap.Modal.getInstance(document.getElementById('reviewModal')).hide();
      showToast(res.message);
      // Cập nhật DOM theo id
      const id = currentCT.id;
      const duyetBtn = document.querySelector(`[onclick="duyetNhanh(${id})"]`);
      const huyBtn   = document.querySelector(`[onclick="huyDuyet(${id})"]`);
      const rowEl    = (duyetBtn || huyBtn)?.closest('tr');
      if (rowEl) {
        const badgeCell = rowEl.querySelector('td:nth-child(5)');
        if (action === 'duyet') {
          if (badgeCell) badgeCell.innerHTML = '<span class="badge-approve"><i class="fas fa-check-double me-1"></i>Đã duyệt</span>';
          const rejectBtn = rowEl.querySelector(`[onclick="openRejectQuick(${id})"]`);
          if (duyetBtn) duyetBtn.outerHTML = `<button class="btn-icon-sm" title="Hủy duyệt" onclick="huyDuyet(${id})"><i class="fas fa-undo"></i></button>`;
          if (rejectBtn) rejectBtn.remove();
        } else {
          if (badgeCell) badgeCell.innerHTML = '<span class="badge-reject"><i class="fas fa-times-circle me-1"></i>Từ chối</span>';
          const rejectBtn = rowEl.querySelector(`[onclick="openRejectQuick(${id})"]`);
          if (duyetBtn) duyetBtn.remove();
          if (rejectBtn) rejectBtn.remove();
          if (huyBtn) huyBtn.remove();
        }
      }
    } else showToast(res.message, 'error');
  });
}

// ===== Duyệt / Từ chối nhanh =====
async function duyetNhanh(id) {
  confirmAction('Phê duyệt công trình này?', async () => {
    const res = await postData('duyet_congtrinh.php', { action: 'duyet', id });
    if (res.success) {
      showToast(res.message);
      // Cập nhật DOM ngay - tìm row chứa nút này
      const btn = document.querySelector(`[onclick="duyetNhanh(${id})"]`);
      if (btn) {
        const row = btn.closest('tr');
        // Cập nhật badge trạng thái
        const badgeCell = row.querySelector('td:nth-child(5)');
        if (badgeCell) badgeCell.innerHTML = '<span class="badge-approve"><i class="fas fa-check-double me-1"></i>Đã duyệt</span>';
        // Thay nút thao tác: bỏ nút duyệt/từ chối, thêm nút hủy duyệt
        const actionCell = row.querySelector('td:last-child');
        const rejectBtn = row.querySelector(`[onclick="openRejectQuick(${id})"]`);
        if (rejectBtn) rejectBtn.remove();
        btn.outerHTML = `<button class="btn-icon-sm" title="Hủy duyệt" onclick="huyDuyet(${id})"><i class="fas fa-undo"></i></button>`;
      }
    } else showToast(res.message, 'error');
  });
}
function openRejectQuick(id) {
  document.getElementById('reject-quick-id').value = id;
  document.getElementById('reject-quick-reason').value = '';
  new bootstrap.Modal(document.getElementById('rejectQuickModal')).show();
}
async function submitRejectQuick() {
  const id = document.getElementById('reject-quick-id').value;
  const ly_do = document.getElementById('reject-quick-reason').value.trim();
  if (!ly_do) { showToast('Vui lòng nhập lý do từ chối!', 'error'); return; }
  const res = await postData('duyet_congtrinh.php', { action: 'tu_choi', id, ly_do });
  if (res.success) {
    bootstrap.Modal.getInstance(document.getElementById('rejectQuickModal')).hide();
    showToast(res.message);
    // Cập nhật DOM ngay
    const duyetBtn = document.querySelector(`[onclick="duyetNhanh(${id})"]`);
    if (duyetBtn) {
      const row = duyetBtn.closest('tr');
      const badgeCell = row.querySelector('td:nth-child(5)');
      if (badgeCell) badgeCell.innerHTML = '<span class="badge-reject"><i class="fas fa-times-circle me-1"></i>Từ chối</span>';
      // Xóa cả 2 nút duyệt nhanh / từ chối nhanh
      const rejectBtn = row.querySelector(`[onclick="openRejectQuick(${id})"]`);
      if (rejectBtn) rejectBtn.remove();
      duyetBtn.remove();
    }
  } else showToast(res.message, 'error');
}
async function huyDuyet(id) {
  confirmAction('Hủy phê duyệt công trình này?', async () => {
    const res = await postData('duyet_congtrinh.php', { action: 'huy_duyet', id });
    if (res.success) {
      showToast(res.message);
      const btn = document.querySelector(`[onclick="huyDuyet(${id})"]`);
      if (btn) {
        const row = btn.closest('tr');
        const badgeCell = row.querySelector('td:nth-child(5)');
        if (badgeCell) badgeCell.innerHTML = '<span class="badge-wait"><i class="fas fa-hourglass-half me-1"></i>Chờ duyệt</span>';

        btn.outerHTML = `<button class="btn-icon-sm success" title="Phê duyệt nhanh" onclick="duyetNhanh(${id})"><i class="fas fa-check"></i></button>
                         <button class="btn-icon-sm danger" title="Từ chối nhanh" onclick="openRejectQuick(${id})"><i class="fas fa-times"></i></button>`;
      }
    }
  });
}
async function xoaCT(id) {
  confirmAction('Xóa vĩnh viễn công trình này?', async () => {
    const res = await postData('duyet_congtrinh.php', { action: 'xoa', id });
    if (res.success) { showToast(res.message); setTimeout(() => location.reload(), 1200); }
  });
}

// ===== In hồ sơ =====
function printItem() {
  if (!currentCT) return;
  const ct = currentCT;
  document.getElementById('p-name').innerText = ct.ho_ten;
  document.getElementById('p-footer-name').innerText = ct.ho_ten;
  document.getElementById('p-job').innerText = (ct.hoc_vi||'') + ' ' + (ct.chuc_vu||'');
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
  document.getElementById('p-dinhmuc').innerText = ct.dinh_muc||0;
  document.getElementById('p-total').innerText = ct.tong_cong_trinh||0;
  document.getElementById('p-note').innerText = ct.ghi_chu||'';
  document.getElementById('p-namhoc-label').innerText = 'Năm học: ' + (ct.ten_nam_hoc||'');
  const adminNote = document.getElementById('r-adminnote').value;
  document.getElementById('p-admin-note-section').innerHTML = adminNote
    ? `<strong>Nhận xét Phòng QLKHCN:</strong> ${adminNote}` : '';
  document.getElementById('p-status').innerText =
    ct.trang_thai === 'da_duyet' ? 'ĐÃ PHÊ DUYỆT' :
    ct.trang_thai === 'tu_choi'  ? 'TỪ CHỐI' : 'CHỜ DUYỆT';
  window.print();
}

// ===== Mở Preview Excel (Mẫu số 2) =====
function openExcelPreview() {
  if (!currentCT) return;
  const ct = currentCT;
  const isiVal    = ct.thuoc_isi == 1 ? 'X' : 'K';
  const scopusVal = ct.thuoc_scopus == 1 ? 'X' : 'K';
  const hdMap     = {tinh_diem:'Tính điểm',khong_tinh_diem:'Không tính điểm',chua_xac_dinh:'Chưa xác định'};
  const hdPlus    = ct.danh_muc_hdgsnn === 'tinh_diem' ? 'X' : '-';
  const hdMinus   = ct.danh_muc_hdgsnn === 'khong_tinh_diem' ? 'X' : '-';
  const namhocLabel = (ct.ten_nam_hoc||'').replace('-',' - ');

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
        <td>${ct.ho_ten}</td>
        <td>${(ct.hoc_vi||'')+' '+(ct.chuc_vu||'')}</td>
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
      <div>Người lập biểu<br/><br/><br/><br/>${ct.ho_ten}</div>
      <div>Trưởng đơn vị<br/><br/><br/><br/>................</div>
      <div>Phòng QLKHCN&amp;HTQT<br/><br/><br/><br/>................</div>
    </div>`;
  document.getElementById('previewOverlay').style.display = 'flex';
}

function closeExcelPreview() {
  document.getElementById('previewOverlay').style.display = 'none';
}

// ===== Tải xuống Excel 1 công trình =====
function downloadExcel() {
  if (!currentCT) return;
  const ct = currentCT;
  let fileName = prompt('Nhập tên file:',
    `NCKH_${(ct.ho_ten||'').replace(/\s+/g,'_')}_${ct.ten_nam_hoc||''}`);
  if (!fileName) return;
  _buildAndDownloadExcel([ct], fileName);
}

// ===== Xuất tổng hợp Excel=====
function exportExcelAll() {
  if (typeof ALL_CT_DATA === 'undefined' || ALL_CT_DATA.length === 0) {
    alert('Không có dữ liệu để xuất!'); return;
  }
  const year = '<...>';
  let fileName = prompt('Nhập tên file:',
    `TongHop_NCKH_KhoaKTCN_${year === 'all' ? 'TatCa' : year}`);
  if (!fileName) return;
  _buildAndDownloadExcel(ALL_CT_DATA, fileName);
}

function _buildAndDownloadExcel(list, fileName) {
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
  const hdMap = {tinh_diem:'Tính điểm',khong_tinh_diem:'Không tính điểm',chua_xac_dinh:'Chưa xác định'};
  // Dùng năm học của item đầu (hoặc "TẤT CẢ" nếu nhiều)
  const years = [...new Set(list.map(d => d.ten_nam_hoc).filter(Boolean))];
  const namhocLabel = years.length === 1 ? years[0].replace('-',' - ') : 'TẤT CẢ NĂM HỌC';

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
      d.ho_ten,
      (d.hoc_vi||'') + ' ' + (d.chuc_vu||''),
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
    ['','...........................','','','...........................','','','','','...........................'],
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
      if (R >= dataStart && R <= dataEnd) {
        ws[addr].s = (C === 5) ? dataStyleLeft : dataStyle;
      }
      if (R === 4) ws[addr].s = { font:{...fontTimes,sz:14,bold:true}, alignment:{horizontal:'center'} };
    }
  }
  ['A1','A2','J1','J2','J3'].forEach(k => {
    if (ws[k]) ws[k].s = { font:{...fontTimes, bold: k!=='J3'}, alignment:{horizontal: k<'J'?'left':'center'} };
  });
  XLSX.utils.book_append_sheet(wb, ws, 'NCKH_KhoaKTCN');
  XLSX.writeFile(wb, fileName + '.xlsx');
}
</script>
JS;

$ctJson = json_encode($congtrinhs, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$extra_script .= "<script>const ALL_CT_DATA = $ctJson;</script>";

require_once '../includes/admin_layout_end.php'; ?>
