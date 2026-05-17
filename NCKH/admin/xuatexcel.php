<?php
// admin/xuatexcel.php - Xuất Excel
require_once '../includes/config.php';
$page_title = 'Xuất Excel Tổng hợp NCKH';
require_once '../includes/admin_layout.php';

$db = getDB();

// Lấy danh sách năm học
$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();
$filter_year  = intval($_GET['year_id'] ?? ($nam_hoc_list[0]['id'] ?? 0));
$filter_dv    = intval($_GET['don_vi_id'] ?? 0);
$don_vi_list  = $db->query("SELECT * FROM don_vi ORDER BY ten_don_vi")->fetchAll();

// Lấy công trình đã duyệt
$sql = "SELECT ct.*, nd.ho_ten, nd.hoc_vi, nd.chuc_vu, nd.hoc_ham,
               nd.email, nd.so_dien_thoai,
               dv.ten_don_vi, nh.ten_nam_hoc
        FROM cong_trinh ct
        JOIN nguoi_dung nd ON ct.nguoi_dung_id = nd.id
        LEFT JOIN don_vi dv ON nd.don_vi_id = dv.id
        LEFT JOIN nam_hoc nh ON ct.nam_hoc_id = nh.id
        WHERE ct.trang_thai = 'da_duyet' AND nd.quyen = 'giaovien'";
$params = [];
if ($filter_year) { $sql .= " AND ct.nam_hoc_id = ?"; $params[] = $filter_year; }
if ($filter_dv)   { $sql .= " AND nd.don_vi_id = ?"; $params[] = $filter_dv; }
$sql .= " ORDER BY dv.ten_don_vi, nd.ho_ten, ct.created_at ASC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$all_ct = $stmt->fetchAll();

// Nhóm theo giảng viên
$gv_map = [];
foreach ($all_ct as $ct) {
    $gid = $ct['nguoi_dung_id'] ?? 0;
    if (!isset($gv_map[$gid])) $gv_map[$gid] = ['info' => $ct, 'congtrinh' => []];
    $gv_map[$gid]['congtrinh'][] = $ct;
}

// Thống kê theo đơn vị
$dv_map = [];
foreach ($all_ct as $ct) {
    $dv = $ct['ten_don_vi'] ?? 'Chưa phân công';
    if (!isset($dv_map[$dv])) $dv_map[$dv] = [];
    $dv_map[$dv][] = $ct;
}

$selected_nh  = null;
foreach ($nam_hoc_list as $nh) { if ($nh['id'] == $filter_year) { $selected_nh = $nh; break; } }
$namhocLabel  = $selected_nh ? $selected_nh['ten_nam_hoc'] : 'Tất cả';

// Tổng hợp trang_thai_gv theo năm học & đơn vị
$ttgv_agg = ['thai_san'=>0, 'nuoi_con'=>0, 'di_hoc'=>0, 'hoan_thanh_dm'=>0];
if ($filter_year) {
    $sql_ttgv = "SELECT tt.loai_trang_thai, COUNT(*) as so_luong
                 FROM trang_thai_gv tt
                 JOIN nguoi_dung nd ON tt.nguoi_dung_id = nd.id
                 WHERE tt.nam_hoc_id = ?";
    $p_ttgv = [$filter_year];
    if ($filter_dv) { $sql_ttgv .= " AND nd.don_vi_id = ?"; $p_ttgv[] = $filter_dv; }
    $sql_ttgv .= " GROUP BY tt.loai_trang_thai";
    $stmt_ttgv = $db->prepare($sql_ttgv); $stmt_ttgv->execute($p_ttgv);
    foreach ($stmt_ttgv->fetchAll() as $row) {
        if ($row['loai_trang_thai']==='nghi_thai_san')     $ttgv_agg['thai_san']      = (int)$row['so_luong'];
        if ($row['loai_trang_thai']==='nuoi_con_nho')      $ttgv_agg['nuoi_con']      = (int)$row['so_luong'];
        if ($row['loai_trang_thai']==='di_hoc_mien_nckh')  $ttgv_agg['di_hoc']        = (int)$row['so_luong'];
        if ($row['loai_trang_thai']==='hoan_thanh_dinh_muc') $ttgv_agg['hoan_thanh_dm'] = (int)$row['so_luong'];
    }
}

$ctJson   = json_encode($all_ct, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$gvMapJson = json_encode($gv_map, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$ttgvAggJson = json_encode($ttgv_agg, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>

<style>
.export-hero { background: linear-gradient(135deg,#1e3a5f,#05578e,#0284c7); border-radius: 16px; padding: 26px 30px; color:#fff; margin-bottom:20px; position:relative; overflow:hidden; }
.export-hero::after{content:'';position:absolute;right:-30px;top:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06);}
.export-hero h4 { font-size:1.2rem; font-weight:800; margin:0 0 4px; }
.export-hero p { opacity:.8; margin:0; font-size:.88rem; }
.opt-card { background:#fff; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.06); border:1px solid #e8edf2; padding:20px; margin-bottom:14px; }
.opt-card .ttl { font-weight:700; font-size:.95rem; color:#1e293b; margin-bottom:4px; }
.opt-card .sub { font-size:.78rem; color:#64748b; margin-bottom:12px; }
.btn-ex { display:inline-flex; align-items:center; gap:7px; padding:9px 18px; border-radius:8px; font-weight:700; font-size:.84rem; border:none; cursor:pointer; transition:all .2s; width:100%; justify-content:center; margin-bottom:6px; }
.btn-ex-green  { background:#16a34a; color:#fff; } .btn-ex-green:hover  { background:#15803d; }
.btn-ex-blue   { background:#05578e; color:#fff; } .btn-ex-blue:hover   { background:#044a78; }
.btn-ex-orange { background:#ea580c; color:#fff; } .btn-ex-orange:hover { background:#c2410c; }
.btn-ex-purple { background:#7c3aed; color:#fff; } .btn-ex-purple:hover { background:#6d28d9; }
.stat-strip { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
.stat-chip { background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:8px 14px; font-size:.8rem; }
.stat-chip strong { display:block; font-size:1.4rem; font-weight:800; color:#0284c7; line-height:1; }
.stat-chip span { color:#64748b; }
.preview-table { width:100%; border-collapse:collapse; font-size:.78rem; }
.preview-table th { background:#f8fafc; padding:7px 10px; font-weight:700; color:#475569; border:1px solid #e2e8f0; text-align:center; }
.preview-table td { padding:6px 9px; border:1px solid #f1f5f9; vertical-align:middle; }
.preview-table tr:hover td { background:#f8fafc; }
.dv-badge { display:inline-block; background:#e0f2fe; color:#0369a1; padding:1px 7px; border-radius:99px; font-size:.7rem; font-weight:700; }
</style>

<div class="export-hero">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <h4><i class="fas fa-file-excel me-2"></i>Xuất Excel Mẫu TGU — Toàn Đơn vị</h4>
      <p>Xuất file đúng Biểu mẫu kê khai NCKH theo mẫu Phòng QLKHCN&HTQT</p>
    </div>
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
      <select name="year_id" class="form-select form-select-sm" style="width:140px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.35)">
        <option value="0" style="color:#000">Tất cả năm học</option>
        <?php foreach($nam_hoc_list as $nh): ?>
        <option value="<?= $nh['id'] ?>" <?= $filter_year==$nh['id']?'selected':'' ?> style="color:#000"><?= htmlspecialchars($nh['ten_nam_hoc']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="don_vi_id" class="form-select form-select-sm" style="width:180px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.35)">
        <option value="0" style="color:#000">Tất cả đơn vị</option>
        <?php foreach($don_vi_list as $dv): ?>
        <option value="<?= $dv['id'] ?>" <?= $filter_dv==$dv['id']?'selected':'' ?> style="color:#000"><?= htmlspecialchars($dv['ten_don_vi']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-light btn-sm fw-bold px-3">Lọc</button>
    </form>
  </div>
</div>

<!-- Stat strip -->
<?php
$tong_ct     = count($all_ct);
$tong_gv     = count($gv_map);
$tong_isi    = count(array_filter($all_ct, fn($r)=>$r['thuoc_isi']==1));
$tong_sco    = count(array_filter($all_ct, fn($r)=>$r['thuoc_scopus']==1));
$tong_bb     = count(array_filter($all_ct, fn($r)=>stripos($r['loai_san_pham'],'bài báo')!==false));
$tong_dt     = count(array_filter($all_ct, fn($r)=>stripos($r['loai_san_pham'],'đề tài')!==false));
?>
<div class="stat-strip">
  <div class="stat-chip"><strong><?= $tong_ct ?></strong><span>CT đã duyệt</span></div>
  <div class="stat-chip"><strong><?= $tong_gv ?></strong><span>Giảng viên</span></div>
  <div class="stat-chip"><strong><?= count($dv_map) ?></strong><span>Đơn vị</span></div>
  <div class="stat-chip"><strong style="color:#16a34a"><?= $tong_isi ?></strong><span>ISI</span></div>
  <div class="stat-chip"><strong style="color:#7c3aed"><?= $tong_sco ?></strong><span>Scopus</span></div>
  <div class="stat-chip"><strong style="color:#0284c7"><?= $tong_bb ?></strong><span>Bài báo</span></div>
  <div class="stat-chip"><strong style="color:#ea580c"><?= $tong_dt ?></strong><span>Đề tài</span></div>
</div>

<div class="row g-3">
  <!-- Export Options -->
  <div class="col-md-4">
    <div class="opt-card">
      <div class="ttl"><i class="fas fa-table me-1 text-success"></i>Sheet 1 — Bảng thống kê</div>
      <div class="sub">Danh sách tất cả công trình đã duyệt theo đúng 22 cột mẫu TGU. Xuất theo từng giảng viên hoặc toàn bộ.</div>
      <button class="btn-ex btn-ex-green" onclick="exportToanBo_Sheet1()">
        <i class="fas fa-download"></i>Xuất Sheet 1 (Toàn bộ GV)
      </button>
      <button class="btn-ex btn-ex-blue" onclick="showGVSelect('sheet1')">
        <i class="fas fa-user"></i>Xuất Sheet 1 (Chọn GV)
      </button>
    </div>

    <div class="opt-card">
      <div class="ttl"><i class="fas fa-list-check me-1 text-primary"></i>Sheet 2 — Tổng hợp toàn ĐV</div>
      <div class="sub">Bảng 20 chỉ tiêu tổng hợp NCKH theo Mẫu 03 gửi Phòng QLKHCN&HTQT.</div>
      <button class="btn-ex btn-ex-blue" onclick="exportToanBo_Sheet2()">
        <i class="fas fa-download"></i>Xuất Sheet 2 (Tổng hợp)
      </button>
    </div>

    <div class="opt-card" style="border:2px solid #ea580c30;background:#fff7ed">
      <div class="ttl" style="color:#9a3412"><i class="fas fa-file-excel me-1"></i>File đầy đủ 2 Sheet</div>
      <div class="sub">Đầy đủ cả 2 sheet — đúng định dạng nộp Phòng QLKHCN&HTQT.</div>
      <button class="btn-ex btn-ex-orange" onclick="exportFull()">
        <i class="fas fa-file-excel"></i>Xuất File Đầy Đủ (2 Sheet)
      </button>
    </div>
  </div>

  <!-- Preview Table -->
  <div class="col-md-8">
    <div class="admin-card">
      <div class="page-header d-flex align-items-center justify-content-between" style="padding:12px 18px;margin:0;border-bottom:1px solid #f1f5f9">
        <span style="font-weight:700;font-size:.9rem;color:#1e293b"><i class="fas fa-eye me-2 text-primary"></i>Xem trước dữ liệu xuất — Năm học <?= htmlspecialchars($namhocLabel) ?></span>
        <span class="badge bg-primary"><?= $tong_ct ?> công trình</span>
      </div>
      <div class="table-responsive" style="max-height:480px;overflow-y:auto;padding:0 0 8px">
        <table class="preview-table">
          <thead style="position:sticky;top:0;z-index:5">
            <tr>
              <th>#</th>
              <th>Họ và tên</th>
              <th>Đơn vị</th>
              <th>Loại SP</th>
              <th>Tên công trình</th>
              <th>Cấp</th>
              <th>ISI</th>
              <th>SCO</th>
              <th>Số CT</th>
              <th>Tích lũy</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($all_ct)): ?>
            <tr><td colspan="10" class="text-center py-4 text-muted">Không có dữ liệu</td></tr>
          <?php else: foreach($all_ct as $i=>$ct): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td>
                <div class="fw-bold" style="color:#05578e;white-space:nowrap"><?= htmlspecialchars($ct['ho_ten']) ?></div>
                <div style="font-size:.7rem;color:#94a3b8"><?= htmlspecialchars($ct['hoc_vi'].' '.$ct['chuc_vu']) ?></div>
              </td>
              <td><span class="dv-badge"><?= htmlspecialchars(mb_substr($ct['ten_don_vi']??'',0,20)) ?></span></td>
              <td style="font-size:.72rem;max-width:100px"><?= htmlspecialchars(mb_substr($ct['loai_san_pham']??'',0,25)) ?></td>
              <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.75rem" title="<?= htmlspecialchars($ct['ten_cong_trinh']) ?>"><?= htmlspecialchars(mb_substr($ct['ten_cong_trinh'],0,55)) ?>…</td>
              <td style="font-size:.72rem;white-space:nowrap"><?= htmlspecialchars(mb_substr($ct['cap_quan_ly']??'',0,18)) ?></td>
              <td class="text-center"><?= $ct['thuoc_isi']?'<i class="fas fa-check text-success"></i>':'' ?></td>
              <td class="text-center"><?= $ct['thuoc_scopus']?'<i class="fas fa-check text-success"></i>':'' ?></td>
              <td class="text-center fw-bold"><?= $ct['so_cong_trinh'] ?></td>
              <td class="text-center fw-bold" style="color:#0284c7"><?= $ct['cong_trinh_tich_luy'] ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- GV Selector Modal -->
<div class="modal fade" id="gvSelectModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:14px;overflow:hidden">
      <div class="modal-header" style="background:linear-gradient(135deg,#1a3a52,#1976d2);color:#fff">
        <h6 class="modal-title fw-bold m-0"><i class="fas fa-user me-2"></i>Chọn giảng viên để xuất</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="max-height:400px;overflow-y:auto" id="gvSelectBody"></div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
        <button class="btn btn-success btn-sm" onclick="doExportSelected()"><i class="fas fa-download me-1"></i>Xuất GV đã chọn</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
const CT_DATA    = <?= $ctJson ?>;
const GV_MAP     = <?= $gvMapJson ?>;
const NAM_HOC    = <?= json_encode($namhocLabel, JSON_UNESCAPED_UNICODE) ?>;
const TTGV_AGG   = <?= $ttgvAggJson ?>; 
let _exportMode  = 'sheet1';

// Shared styles
const fontT   = { name: 'Times New Roman', sz: 11 };
const bold    = (sz=11) => ({ name: 'Times New Roman', sz, bold: true });
const bdrAll  = { top:{style:'thin'}, bottom:{style:'thin'}, left:{style:'thin'}, right:{style:'thin'} };
const sHdr    = { font:bold(), alignment:{horizontal:'center',vertical:'center',wrapText:true}, fill:{fgColor:{rgb:'D9D9D9'}}, border:bdrAll };
const sDat    = { font:fontT, alignment:{horizontal:'center',vertical:'center',wrapText:true}, border:bdrAll };
const sLft    = { ...sDat, alignment:{...sDat.alignment, horizontal:'left'} };
const sNum    = { ...sDat, font:{...fontT, bold:true} };

function applyBaseFont(ws) {
  const range = XLSX.utils.decode_range(ws['!ref']||'A1');
  for (let R=range.s.r; R<=range.e.r; R++)
    for (let C=range.s.c; C<=range.e.c; C++) {
      const a = XLSX.utils.encode_cell({r:R,c:C});
      if (!ws[a]) ws[a]={t:'z'};
      ws[a].s = { ...(ws[a].s||{}), font:fontT };
    }
}

function buildSheet1(list, donVi='') {
  const today = new Date();
  const rows = [
    ['TRƯỜNG ĐẠI HỌC TIỀN GIANG','','','','','','','','','','',
     'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM','','','','','','','','','',''],
    [`ĐƠN VỊ: ${donVi}`,'','','','','','','','','','',
     'Độc lập - Tự do - Hạnh phúc','','','','','','','','','',''],
    ['','','','','','','','','','','','','','','','','','','','','',''],
    [`BẢNG THỐNG KÊ CÔNG TRÌNH NGHIÊN CỨU KHOA HỌC CỦA VIÊN CHỨC NĂM HỌC ${NAM_HOC}`,'','','','','','','','','','','','','','','','','','','','',''],
    ['','','','','','','','','','','','','','','','','','','','','',''],
    ['TT','Họ và tên','Chức vụ','Loại sản phẩm NCKH','Cấp','Tên sản phẩm NCKH',
     'Ngày công bố / Ngày nghiệm thu',
     'Xếp loại','Đơn vị công nhận','Chỉ số ISSN/ISBN',
     'Thuộc danh mục ISI','Thuộc danh mục SCOPUS',
     'Tạp chí QT khác có ISSN',
     'HĐGSNN tính điểm','HĐGSNN không tính điểm',
     'Vai trò','Số CT tính','Công trình thừa','CT tích lũy','Định mức','Tổng CT','Ghi chú'],
    [1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22],
  ];
  list.forEach((ct,i) => {
    rows.push([
      i+1, ct.ho_ten||'', (ct.hoc_vi?ct.hoc_vi+' ':'')+( ct.chuc_vu||''),
      ct.loai_san_pham||'', ct.cap_quan_ly||'', ct.ten_cong_trinh||'',
      ct.ngay_cong_bo?ct.ngay_cong_bo.substr(0,10):'',
      ct.xe_p_loai||'', ct.don_vi_cong_nhan||'', ct.chi_so_issn||'',
      ct.thuoc_isi==1?'X':'', ct.thuoc_scopus==1?'X':'',
      (!ct.thuoc_isi&&!ct.thuoc_scopus&&ct.chi_so_issn&&(ct.cap_quan_ly||'').includes('quốc tế'))?'X':'',
      ct.danh_muc_hdgsnn==='tinh_diem'?'X':'',
      ct.danh_muc_hdgsnn==='khong_tinh_diem'?'X':'',
      ct.vai_tro||'',
      parseFloat(ct.so_cong_trinh)||0, parseFloat(ct.cong_trinh_thua)||0,
      parseFloat(ct.cong_trinh_tich_luy)||0, parseFloat(ct.dinh_muc)||0,
      parseFloat(ct.tong_cong_trinh)||0, ct.ghi_chu||''
    ]);
  });
  rows.push([''],
    ['','Ghi chú: Cột 16 (Vai trò): TGC: Tác giả chính; TV: Thành viên.'],
    ['','','','','','','','','','','','',
     `Tiền Giang, ngày ${today.getDate()} tháng ${today.getMonth()+1} năm ${today.getFullYear()}`],
    ['','PHÒNG QLKHCN&HTQT','','','','','','LÃNH ĐẠO ĐƠN VỊ','','','','','','','','','NGƯỜI LẬP BẢNG'],
    ['','','','','','','','BAN GIÁM HIỆU'],
    [''],[''],
    ['','','','','','','','...................................','','','','','','','','',list.length>0?list[0].ho_ten:'']
  );
  const ws = XLSX.utils.aoa_to_sheet(rows);
  ws['!cols'] = [{wch:4},{wch:20},{wch:18},{wch:20},{wch:16},{wch:44},{wch:14},{wch:8},{wch:22},{wch:14},{wch:8},{wch:8},{wch:8},{wch:10},{wch:10},{wch:16},{wch:6},{wch:8},{wch:8},{wch:8},{wch:8},{wch:16}];
  ws['!merges'] = [
    {s:{r:0,c:0},e:{r:0,c:4}},{s:{r:1,c:0},e:{r:1,c:4}},
    {s:{r:0,c:11},e:{r:0,c:21}},{s:{r:1,c:11},e:{r:1,c:21}},
    {s:{r:3,c:0},e:{r:3,c:21}},{s:{r:4,c:0},e:{r:4,c:21}},
  ];
  applyBaseFont(ws);
  for(let c=0;c<=21;c++){
    const a=XLSX.utils.encode_cell({r:5,c}); if(ws[a])ws[a].s=sHdr;
    const b=XLSX.utils.encode_cell({r:6,c}); if(ws[b])ws[b].s={...sDat,fill:{fgColor:{rgb:'EFF6FF'}}};
  }
  list.forEach((_,i)=>{
    for(let c=0;c<=21;c++){
      const a=XLSX.utils.encode_cell({r:7+i,c});
      if(!ws[a])ws[a]={t:'z'};
      ws[a].s = c===5?sLft:[16,17,18,19,20].includes(c)?sNum:sDat;
    }
  });
  if(ws['D4'])ws['D4'].s={font:bold(13),alignment:{horizontal:'center',vertical:'center',wrapText:true}};
  return ws;
}

// ======================== SHEET 2 ADMIN ========================
function buildSheet2(list, donVi='', ttgvAgg) {
  const today = new Date();
  ttgvAgg = ttgvAgg || {thai_san:0, nuoi_con:0, di_hoc:0, hoan_thanh_dm:0};
  const V = v => (v || v===0) ? v : 0;

  // ── Styles ──────────────────────────────────────────────
  const bdr  = { top:{style:'thin',color:{rgb:'000000'}}, bottom:{style:'thin',color:{rgb:'000000'}},
                  left:{style:'thin',color:{rgb:'000000'}}, right:{style:'thin',color:{rgb:'000000'}} };
  const bdrMed = { top:{style:'medium',color:{rgb:'000000'}}, bottom:{style:'medium',color:{rgb:'000000'}},
                   left:{style:'medium',color:{rgb:'000000'}}, right:{style:'medium',color:{rgb:'000000'}} };
  const fntBase = {name:'Times New Roman', sz:11};
  const fntBold = {name:'Times New Roman', sz:11, bold:true};
  const fntBold13 = {name:'Times New Roman', sz:13, bold:true};
  const fntSm   = {name:'Times New Roman', sz:10};
  const fntSmBold = {name:'Times New Roman', sz:10, bold:true};

  const sCtr  = (f=fntBase,bg=null) => ({font:f, alignment:{horizontal:'center',vertical:'center',wrapText:true}, border:bdr, ...(bg?{fill:{fgColor:{rgb:bg}}}:{})});
  const sLft  = (f=fntBase,bg=null) => ({font:f, alignment:{horizontal:'left',  vertical:'center',wrapText:true}, border:bdr, ...(bg?{fill:{fgColor:{rgb:bg}}}:{})});
  const sNoB  = (f=fntBase) => ({font:f, alignment:{horizontal:'center',vertical:'center',wrapText:true}});
  const sLftNoB = (f=fntBase) => ({font:f, alignment:{horizontal:'left',vertical:'center',wrapText:true}});

  const HDR_BG = 'D9D9D9';
  const SUB_BG = 'EFF6FF';

  // ── Calculations ─────────────────────────────────────────
  const isDT  = d=>/đề tài|dự án/i.test(d.loai_san_pham||'');
  const isHT  = d=>/hội thảo khoa học/i.test(d.loai_san_pham||'');
  const isTL  = d=>/tham luận/i.test(d.loai_san_pham||'');
  const isBB  = d=>/bài báo/i.test(d.loai_san_pham||'');
  const cap   = d => (d.cap_quan_ly||'').toLowerCase();

  const dtQT  = list.filter(d=>isDT(d)&&/quốc tế/.test(cap(d))).length;
  const dtQG  = list.filter(d=>isDT(d)&&/quốc gia/.test(cap(d))).length;
  const dtTB  = list.filter(d=>isDT(d)&&(/tỉnh/.test(cap(d))||/bộ/.test(cap(d)))).length;
  const dtCS  = list.filter(d=>isDT(d)&&/cơ sở/.test(cap(d))).length;
  const dtTG  = list.filter(d=>isDT(d)&&/trường|tgu|đhtg/.test(cap(d))).length;

  const htQT  = list.filter(d=>isHT(d)&&/quốc tế/.test(cap(d))).length;
  const htQG  = list.filter(d=>isHT(d)&&/quốc gia/.test(cap(d))).length;
  const htTR  = list.filter(d=>isHT(d)&&/trường/.test(cap(d))).length;
  const htKH  = list.filter(d=>isHT(d)&&/khoa/.test(cap(d))).length;

  const tlQT    = list.filter(d=>isTL(d)&&/quốc tế/.test(cap(d))).length;
  const tlQGB   = list.filter(d=>isTL(d)&&(/quốc gia|khu vực|^cấp bộ/.test(cap(d)))).length;
  const tlTinh  = list.filter(d=>isTL(d)&&/tỉnh/.test(cap(d))).length;
  const tlTRkhac= list.filter(d=>isTL(d)&&/trường khác/.test(cap(d))).length;
  const tlTR    = list.filter(d=>isTL(d)&&/đhtg|tiền giang|tgu|cấp trường/.test(cap(d))&&!/trường khác/.test(cap(d))).length;
  const tlKH    = list.filter(d=>isTL(d)&&/khoa/.test(cap(d))).length;

  const bbTN_tgu= list.filter(d=>isBB(d)&&!/quốc tế/.test(cap(d))&&/tiền giang/i.test(d.don_vi_cong_nhan||'')).length;
  const bbTN_td = list.filter(d=>isBB(d)&&!/quốc tế/.test(cap(d))&&d.danh_muc_hdgsnn==='tinh_diem').length;
  const bbTN_k  = list.filter(d=>isBB(d)&&!/quốc tế/.test(cap(d))&&d.danh_muc_hdgsnn==='khong_tinh_diem').length;
  const isi     = list.filter(d=>d.thuoc_isi==1).length;
  const sco     = list.filter(d=>d.thuoc_scopus==1).length;
  const bbQT_o  = list.filter(d=>isBB(d)&&/quốc tế/.test(cap(d))&&!d.thuoc_isi&&!d.thuoc_scopus&&d.chi_so_issn).length;

  const tlgd    = list.filter(d=>/tài liệu giảng dạy/i.test(d.loai_san_pham||'')).length;
  const gt      = list.filter(d=>/giáo trình/i.test(d.loai_san_pham||'')).length;
  const sachNN  = list.filter(d=>/sách chuyên khảo/i.test(d.loai_san_pham||'')&&/nước ngoài/.test(cap(d))).length;
  const sachVN  = list.filter(d=>/sách chuyên khảo/i.test(d.loai_san_pham||'')&&!/nước ngoài/.test(cap(d))).length;

  const uniqueGV    = [...new Set(list.map(d=>d.nguoi_dung_id))].length;
  const svNghiemThu = list.filter(d=>/đề tài sinh viên/i.test(d.loai_san_pham||'')).length;
  const datGiaiVC   = list.filter(d=>/đạt giải \(viên chức\)/i.test(d.loai_san_pham||'')).length;
  const datGiaiSV   = list.filter(d=>/đạt giải \(sinh viên\)/i.test(d.loai_san_pham||'')).length;
  const quyenTacGia = list.filter(d=>/quyền tác giả/i.test(d.loai_san_pham||'')).length;
  const sangKien    = list.filter(d=>/sáng kiến/i.test(d.loai_san_pham||'')).length;
  const lichSuDP    = list.filter(d=>/lịch sử địa phương/i.test(d.loai_san_pham||'')).length;
  const caKhuc      = list.filter(d=>/ca khúc|sáng tác/i.test(d.loai_san_pham||'')).length;

  const ngay = `Tiền Giang, ngày ${today.getDate()} tháng ${today.getMonth()+1} năm ${today.getFullYear()}`;

  // ── Row builder ──────────────────────────────────────────

  const dataRows = [
    [1,  'Tổng số đề tài, dự án KH&CN:',                                                          V(dtQT+dtQG+dtTB+dtCS+dtTG), '',  '', true],
    ['', '* Cấp Quốc tế:',                                                                         V(dtQT),   '', '', false],
    ['', '* Cấp Quốc gia:',                                                                        V(dtQG),   '', '', false],
    ['', '* Cấp Tỉnh, Bộ:',                                                                        V(dtTB),   '', '', false],
    ['', '* Cấp Cơ sở:',                                                                           V(dtCS),   '', '', false],
    ['', '* Cấp Trường ĐHTG:',                                                                     V(dtTG),   '', '', false],
    [2,  'Tổng số Hội thảo Khoa học do đơn vị tổ chức:',                                           V(htQT+htQG+htTR+htKH), '', '', true],
    ['', '* Cấp Quốc tế:',                                                                         V(htQT),   '', '', false],
    ['', '* Cấp Quốc gia:',                                                                        V(htQG),   '', '', false],
    ['', '* Cấp Trường:',                                                                          V(htTR),   '', '', false],
    ['', '* Cấp Khoa:',                                                                            V(htKH),   '', '', false],
    [3,  'Tổng số bài tham luận đăng trong kỷ yếu hội thảo khoa học (Kể cả được xuất bản có mã số ISBN):',
                                                                                                   V(tlQT+tlQGB+tlTinh+tlTRkhac+tlTR+tlKH), '', '', true],
    ['', '* Cấp Quốc tế:',                                                                         V(tlQT),   '', '', false],
    ['', '* Cấp Khu vực, Bộ, Quốc gia:',                                                           V(tlQGB),  '', '', false],
    ['', '* Cấp Tỉnh:',                                                                            V(tlTinh), '', '', false],
    ['', '* Cấp Trường khác (tính tương đương cấp trường ĐHTG):',                                  V(tlTRkhac),'','', false],
    ['', '* Cấp Trường ĐHTG:',                                                                     V(tlTR),   '', '', false],
    ['', '* Cấp Khoa:',                                                                            V(tlKH),   '', '', false],
    [4,  'Tổng số bài báo khoa học đăng trên tạp chí trong nước:',                                 V(bbTN_tgu+bbTN_td+bbTN_k), '', '', true],
    ['', '* Tạp chí KH Trường Đại học Tiền Giang',                                                V(bbTN_tgu),'','', false],
    ['', '* Danh mục Tạp chí được tính điểm của HĐGSNN',                                           V(bbTN_td),'', '', false],
    ['', '* Danh mục Tạp chí không được tính điểm của HĐGSNN (có mã ISSN)',                        V(bbTN_k), '', '', false],
    ['', 'Tổng số bài báo khoa học đăng trên tạp chí quốc tế:',                                    V(isi+sco+bbQT_o), '', '', true],
    ['', '* Thuộc danh mục ISI (SCI, SSCI, A&HCI, SCIE):',                                        V(isi),    '', '', false],
    ['', '* Thuộc danh mục Scopus:',                                                               V(sco),    '', '', false],
    ['', '* Tạp chí KH quốc tế khác có mã ISSN:',                                                 V(bbQT_o), '', '', false],
    [5,  'Tổng số Tài liệu giảng dạy được biên soạn:',                                             V(tlgd),   '', '', true],
    [6,  'Tổng số Giáo trình được biên soạn:',                                                      V(gt),     '', '', true],
    [7,  'Tổng số tài liệu được xuất bản thành sách dùng làm tài liệu tham khảo (Sách chuyên khảo):',
                                                                                                   V(sachNN+sachVN), '', '', true],
    ['', '* Viết bằng tiếng nước ngoài:',                                                          V(sachNN), '', '', false],
    ['', '* Viết bằng tiếng Việt:',                                                               V(sachVN), '', '', false],
    [8,  'Tổng số GV có sản phẩm NCKH mới trong năm học:',                                        V(uniqueGV), '', '', true],
    [9,  'Tổng số GV hoàn thành đủ định mức công trình NCKH theo quy định:',                       ttgvAgg.hoan_thanh_dm||0, '', '', true],
    [10, 'Tổng số VC khối hành chính tham gia NCKH:',                                              '', '', '', true],
    [11, 'Tổng số VC nữ nghỉ thai sản:',                                                           ttgvAgg.thai_san||0, '', '', true],
    [12, 'Tổng số VC nữ tham gia nuôi con nhỏ (sau năm sinh con):',                                ttgvAgg.nuoi_con||0, '', '', true],
    [13, 'Tổng số VC đi học được miễn giờ NCKH (bao gồm VC đi học tiến sĩ, đi học ngoại ngữ chuẩn bị tham dự khóa đào tạo sau đại học được BGH phê duyệt, nhận bằng tốt nghiệp Văn bằng 2 ngoại ngữ):',
                                                                                                   ttgvAgg.di_hoc||0, '', '', true],
    [14, 'Số lượng đề tài NCKH cấp Trường của sinh viên được nghiệm thu:',                         V(svNghiemThu), '', '', true],
    [15, 'Số lượng sản phẩm đạt giải tại các cuộc thi có tính chất nghiên cứu, sáng tạo (của viên chức):',
                                                                                                   V(datGiaiVC), '', '', true],
    [16, 'Số lượng sản phẩm đạt giải tại các cuộc thi có tính chất nghiên cứu, sáng tạo (của sinh viên):',
                                                                                                   V(datGiaiSV), '', '', true],
    [17, 'Số lượng sản phẩm được quyết định công nhận quyền tác giả:',                             V(quyenTacGia), '', '', true],
    [18, 'Số lượng Sáng kiến được nghiệm thu:',                                                    V(sangKien), '', '', true],
    [19, 'Số lượng đề tài viết về lịch sử địa phương đã được xuất bản:',                           V(lichSuDP), '', '', true],
    [20, 'Số lượng ca khúc (sáng tác) được đăng trong tuyển tập từ cấp tỉnh hoặc tương đương trở lên:',
                                                                                                   V(caKhuc), '', '', true],
  ];

  // Build AOA
  const HEADER_ROW = 5; 
  const DATA_START = 6;

  const aoa = [
    // Row 0 — Mẫu label
    [null, null, null, null, null, 'Mẫu số 2'],
    // Row 1 — Trường & CHXHCN
    ['TRƯỜNG ĐẠI HỌC TIỀN GIANG', null, null, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM', null, null],
    // Row 2 — Đơn vị & Doc lap
    [`PHÒNG: ${donVi}`, null, null, 'Độc lập - Tự do - Hạnh phúc', null, null],
    // Row 3 — Blank
    [null,null,null,null,null,null],
    // Row 4 — Title
    [`BẢNG TỔNG HỢP HOẠT ĐỘNG NGHIÊN CỨU KHOA HỌC NĂM HỌC ${NAM_HOC}`, null, null, null, null, null],
    // Row 5 — Column headers
    ['TT', 'Tình hình tham gia hoạt động KH&CN của Đơn vị', null, 'Số lượng', 'Tỷ lệ %', 'Ghi chú'],
    // data rows added below
  ];

  dataRows.forEach(([tt, label, sl, tyle, ghichu]) => {
    aoa.push([tt===''?null:tt, label, null, sl===''?null:sl, tyle===''?null:tyle, ghichu===''?null:ghichu]);
  });

  // Footer rows
  const footerStart = aoa.length;
  aoa.push(
    [null, null, null, null, null, null],
    [null, null, null, ngay, null, null],
    [null, 'NGƯỜI LẬP', null, null, 'LÃNH ĐẠO ĐƠN VỊ', null],
    [null, null, null, null, null, null],
    [null, null, null, null, null, null],
    [null, null, null, null, null, null],
  );

  const ws = XLSX.utils.aoa_to_sheet(aoa);

  // ── Column widths ─────────────────────────────────────────
  ws['!cols'] = [{wch:5}, {wch:60}, {wch:2}, {wch:12}, {wch:10}, {wch:38}];

  // ── Row heights ───────────────────────────────────────────
  ws['!rows'] = [];
  ws['!rows'][0] = {hpt:18};
  ws['!rows'][1] = {hpt:22};
  ws['!rows'][2] = {hpt:18};
  ws['!rows'][3] = {hpt:8};
  ws['!rows'][4] = {hpt:30};
  ws['!rows'][5] = {hpt:40}; 
  dataRows.forEach(([,,,,, isMain], i) => {
    ws['!rows'][DATA_START + i] = {hpt: isMain ? 22 : 18};
  });

  // ── Merges ────────────────────────────────────────────────
  ws['!merges'] = [
    // Row 0 
    {s:{r:0,c:3},e:{r:0,c:5}},
    // Row 1
    {s:{r:1,c:0},e:{r:1,c:2}},
    {s:{r:1,c:3},e:{r:1,c:5}},
    // Row 2
    {s:{r:2,c:0},e:{r:2,c:2}},
    {s:{r:2,c:3},e:{r:2,c:5}},
    // Row 3 blank
    {s:{r:3,c:0},e:{r:3,c:5}},
    // Row 4 title
    {s:{r:4,c:0},e:{r:4,c:5}},
    // Header B+C 
    {s:{r:5,c:1},e:{r:5,c:2}},
    // Footer
    {s:{r:footerStart+1,c:3},e:{r:footerStart+1,c:5}},
    {s:{r:footerStart+2,c:4},e:{r:footerStart+2,c:5}},
  ];
  dataRows.forEach((_, i) => {
    ws['!merges'].push({s:{r:DATA_START+i,c:1},e:{r:DATA_START+i,c:2}});
  });

  // ── Apply styles ──────────────────────────────────────────
  const setCell = (r, c, style, val) => {
    const a = XLSX.utils.encode_cell({r,c});
    if (!ws[a]) ws[a] = {t: val!==undefined&&val!==null?(typeof val==='number'?'n':'s'):'s', v: val!==undefined?val:''};
    else if (ws[a].t === 'z') { ws[a].t = 's'; ws[a].v = ''; }
    ws[a].s = style;
  };

  // Row 1 — header text
  setCell(1,0,{font:fntBold, alignment:{horizontal:'center',vertical:'center',wrapText:true}});
  setCell(1,3,{font:fntBold, alignment:{horizontal:'center',vertical:'center',wrapText:true}});
  setCell(2,0,{font:fntBase, alignment:{horizontal:'center',vertical:'center',wrapText:true}});
  setCell(2,3,{font:fntBase, alignment:{horizontal:'center',vertical:'center',wrapText:true}});
  setCell(0,5,{font:fntSm,   alignment:{horizontal:'right',vertical:'center'}});

  // Row 4 title
  setCell(4,0,{font:fntBold13, alignment:{horizontal:'center',vertical:'center',wrapText:true}});

  // Header row (row 5) — all 6 
  for(let c=0;c<6;c++) {
    const hdrAddr = XLSX.utils.encode_cell({r:5,c});
    if (!ws[hdrAddr]) ws[hdrAddr] = {t:'s', v:''};
    else if (ws[hdrAddr].t === 'z') { ws[hdrAddr].t = 's'; ws[hdrAddr].v = ''; }
    ws[hdrAddr].s = {font:fntBold, alignment:{horizontal:'center',vertical:'center',wrapText:true},
      fill:{fgColor:{rgb:HDR_BG}}, border:bdr};
  }

  dataRows.forEach(([tt,label,sl,tyle,ghichu,isMain], i) => {
    const r = DATA_START + i;
    const fillStyle = {fgColor:{rgb: isMain ? 'FFFFFF' : SUB_BG}};

    const sc = (col, sty) => {
      const a = XLSX.utils.encode_cell({r, c:col});
      if (!ws[a]) ws[a] = {t:'s', v:''};
      else if (ws[a].t === 'z') { ws[a].t = 's'; ws[a].v = ''; }
      ws[a].s = sty;
    };

    // Col A
    sc(0, {font:isMain?fntBold:fntBase, alignment:{horizontal:'center',vertical:'center',wrapText:true}, fill:fillStyle, border:bdr});
    // Col B (merged with C)
    sc(1, {font:isMain?fntSmBold:fntSm, alignment:{horizontal:'left',vertical:'center',wrapText:true}, fill:fillStyle, border:bdr});
    sc(2, {font:fntSm, border:bdr, fill:fillStyle});
    // Col D — So luong
    sc(3, {font:isMain?fntBold:fntBase, alignment:{horizontal:'center',vertical:'center'}, fill:fillStyle, border:bdr});
    // Col E — Ty le % 
    sc(4, {font:fntBase, alignment:{horizontal:'center',vertical:'center'}, fill:fillStyle, border:bdr});
    // Col F — Ghi chu 
    sc(5, {font:{name:'Times New Roman',sz:10,italic:true}, alignment:{horizontal:'left',vertical:'center',wrapText:true}, fill:fillStyle, border:bdr});
  });

  // Footer styles
  setCell(footerStart+1,3,{font:fntBase, alignment:{horizontal:'right',vertical:'center'}});
  setCell(footerStart+2,1,{font:fntBold, alignment:{horizontal:'center',vertical:'center'}});
  setCell(footerStart+2,4,{font:fntBold, alignment:{horizontal:'center',vertical:'center'}});

  // ── Force border toàn bộ vùng bảng dữ liệu  ─────
  const lastDataRow = DATA_START + dataRows.length - 1;
  for (let rr = 5; rr <= lastDataRow; rr++) {
    for (let cc = 0; cc < 6; cc++) {
      const addr = XLSX.utils.encode_cell({r:rr, c:cc});
      if (!ws[addr]) {
        ws[addr] = {t:'s', v:''};
      } else if (ws[addr].t === 'z') {
        ws[addr].t = 's';
        ws[addr].v = '';
      }
      if (!ws[addr].s) {
        const isHdrRow = (rr === 5);
        ws[addr].s = {
          font: fntBase,
          border: bdr,
          fill: {fgColor:{rgb: isHdrRow ? HDR_BG : 'FFFFFF'}},
          alignment: {horizontal:'center', vertical:'center'}
        };
      } else if (!ws[addr].s.border) {
        ws[addr].s.border = bdr;
      }
    }
  }

  return ws;
}

function exportToanBo_Sheet1() {
  if(!CT_DATA||!CT_DATA.length){alert('Không có dữ liệu đã duyệt!');return;}
  const wb=XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, buildSheet1(CT_DATA,'Toàn Trường'), 'Mẫu Đơn vị tổng hợp công trình');
  XLSX.writeFile(wb, `NCKH_ToanBo_Sheet1_${NAM_HOC.replace(/-/g,'_')}.xlsx`);
}

function exportToanBo_Sheet2() {
  if(!CT_DATA||!CT_DATA.length){alert('Không có dữ liệu đã duyệt!');return;}
  const wb=XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, buildSheet2(CT_DATA,'Toàn Trường',TTGV_AGG), 'Tổng hợp hoạt động NCKH toàn ĐV');
  XLSX.writeFile(wb, `NCKH_ToanBo_Sheet2_${NAM_HOC.replace(/-/g,'_')}.xlsx`);
}

function exportFull() {
  if(!CT_DATA||!CT_DATA.length){alert('Không có dữ liệu đã duyệt!');return;}
  const wb=XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, buildSheet1(CT_DATA,'Toàn Trường'), 'Mẫu Đơn vị tổng hợp công trình');
  XLSX.utils.book_append_sheet(wb, buildSheet2(CT_DATA,'Toàn Trường',TTGV_AGG), 'Tổng hợp hoạt động NCKH toàn ĐV');
  XLSX.writeFile(wb, `BieumauKekhai_NCKH_ToanTruong_${NAM_HOC.replace(/-/g,'_')}.xlsx`);
}

function showGVSelect(mode) {
  _exportMode = mode;
  const body = document.getElementById('gvSelectBody');
  let html = '<div class="p-3"><div class="d-flex gap-2 mb-2"><button class="btn btn-sm btn-outline-primary" onclick="checkAll(true)">Chọn tất</button><button class="btn btn-sm btn-outline-secondary" onclick="checkAll(false)">Bỏ chọn</button></div>';
  for(const [gid, gv] of Object.entries(GV_MAP)) {
    const info = gv.info;
    html += `<div class="form-check p-2 border-bottom"><input class="form-check-input" type="checkbox" name="gvcheck" value="${gid}" id="gv${gid}" checked>
      <label class="form-check-label d-flex gap-2 align-items-center" for="gv${gid}">
        <strong>${info.ho_ten}</strong>
        <span class="text-muted small">${info.chuc_vu||''}</span>
        <span class="badge bg-primary">${gv.congtrinh.length} CT</span>
      </label></div>`;
  }
  html += '</div>';
  body.innerHTML = html;
  new bootstrap.Modal(document.getElementById('gvSelectModal')).show();
}

function checkAll(v) { document.querySelectorAll('input[name=gvcheck]').forEach(c=>c.checked=v); }

function doExportSelected() {
  const checked = [...document.querySelectorAll('input[name=gvcheck]:checked')].map(c=>c.value);
  if(!checked.length){alert('Vui lòng chọn ít nhất 1 giảng viên!');return;}
  const filtered = CT_DATA.filter(ct=>checked.includes(String(ct.nguoi_dung_id)));
  if(!filtered.length){alert('Không có CT đã duyệt cho GV đã chọn!');return;}
  const wb=XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, buildSheet1(filtered,'Đơn vị'), 'Mẫu Đơn vị tổng hợp công trình');
  XLSX.writeFile(wb, `NCKH_ChonGV_Sheet1_${NAM_HOC.replace(/-/g,'_')}.xlsx`);
  bootstrap.Modal.getInstance(document.getElementById('gvSelectModal')).hide();
}

</script>

<?php require_once '../includes/admin_layout_end.php'; ?>
