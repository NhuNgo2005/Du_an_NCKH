<?php
// giaovien/tonghop.php - Tổng kết NCKH cá nhân
require_once '../includes/config.php';
$page_title = 'Tổng kết NCKH';
require_once '../includes/gv_layout.php';

$db  = getDB();
$uid = $_SESSION['user_id'];
$currentUser = getCurrentUser();

// --- Lấy danh sách năm học ---
$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();
$filter_year  = intval($_GET['year_id'] ?? ($nam_hoc_list[0]['id'] ?? 0));

// --- Công trình đã duyệt theo năm học ---
$sql = "SELECT ct.*, nh.ten_nam_hoc
        FROM cong_trinh ct
        LEFT JOIN nam_hoc nh ON ct.nam_hoc_id = nh.id
        WHERE ct.nguoi_dung_id = ?";
$params = [$uid];
if ($filter_year) { $sql .= " AND ct.nam_hoc_id = ?"; $params[] = $filter_year; }
$sql .= " ORDER BY ct.created_at ASC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$all_ct = $stmt->fetchAll();

$duyet_ct = array_filter($all_ct, fn($r) => $r['trang_thai'] === 'da_duyet');
$duyet_ct = array_values($duyet_ct);

// --- Tổng hợp số liệu ---
$tong_duyet    = count($duyet_ct);
$tong_tich_luy = array_sum(array_column($duyet_ct, 'cong_trinh_tich_luy'));
$tong_dinh_muc = $duyet_ct ? max(array_column($duyet_ct, 'dinh_muc')) : 0;
$tong_final    = array_sum(array_column($duyet_ct, 'tong_cong_trinh'));
$hoan_thanh    = $tong_dinh_muc > 0 ? ($tong_tich_luy >= $tong_dinh_muc) : false;

// Phân loại
$cnt_bb_qt     = count(array_filter($duyet_ct, fn($r) => stripos($r['loai_san_pham'],'bài báo') !== false && stripos($r['cap_quan_ly'],'quốc tế') !== false));
$cnt_bb_tn     = count(array_filter($duyet_ct, fn($r) => stripos($r['loai_san_pham'],'bài báo') !== false && stripos($r['cap_quan_ly'],'quốc tế') === false));
$cnt_tl        = count(array_filter($duyet_ct, fn($r) => stripos($r['loai_san_pham'],'tham luận') !== false || stripos($r['loai_san_pham'],'hội thảo') !== false));
$cnt_dt        = count(array_filter($duyet_ct, fn($r) => stripos($r['loai_san_pham'],'đề tài') !== false || stripos($r['loai_san_pham'],'dự án') !== false));
$cnt_isi       = count(array_filter($duyet_ct, fn($r) => $r['thuoc_isi'] == 1));
$cnt_scopus    = count(array_filter($duyet_ct, fn($r) => $r['thuoc_scopus'] == 1));
$cnt_tinh_diem = count(array_filter($duyet_ct, fn($r) => $r['danh_muc_hdgsnn'] === 'tinh_diem'));

$selected_nh = null;
foreach ($nam_hoc_list as $nh) { if ($nh['id'] == $filter_year) { $selected_nh = $nh; break; } }
$namhocLabel = $selected_nh ? $selected_nh['ten_nam_hoc'] : 'Tất cả';
?>

<style>
.summary-hero { background: linear-gradient(135deg,#05578e 0%,#0284c7 60%,#00b4d8 100%); border-radius: 16px; padding: 28px 32px; color: #fff; margin-bottom: 22px; position: relative; overflow: hidden; }
.summary-hero::after { content:''; position:absolute; right:-40px; top:-40px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,.07); }
.summary-hero h4 { font-size: 1.3rem; font-weight: 800; margin: 0 0 4px; }
.summary-hero p { opacity: .8; margin: 0; font-size: .9rem; }
.kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-bottom: 20px; }
.kpi-card { background: #fff; border-radius: 12px; padding: 18px 16px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: 1px solid #e8edf2; text-align: center; }
.kpi-val { font-size: 2rem; font-weight: 800; line-height: 1; margin-bottom: 4px; }
.kpi-lbl { font-size: .72rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
.status-ok  { color: #16a34a; } .status-warn { color: #f59e0b; } .status-bad { color: #dc2626; }
.section-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: 1px solid #e8edf2; margin-bottom: 18px; overflow: hidden; }
.sc-head { padding: 14px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; }
.sc-head .ttl { font-size: .93rem; font-weight: 700; color: #1e293b; margin: 0; }
.sc-body { padding: 18px 20px; }
.progress-lg { height: 14px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
.progress-lg .bar { height: 100%; border-radius: 99px; background: linear-gradient(90deg,#05578e,#00b4d8); transition: width .5s; }
.tbl-mini { width: 100%; border-collapse: collapse; font-size: .82rem; }
.tbl-mini th { background: #f8fafc; padding: 8px 10px; font-weight: 700; color: #475569; border-bottom: 2px solid #e2e8f0; text-align: left; }
.tbl-mini td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.tbl-mini tr:last-child td { border-bottom: none; }
.badge-loai { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: .7rem; font-weight: 700; }
.badge-bb { background: #dbeafe; color: #1d4ed8; }
.badge-tl { background: #dcfce7; color: #166534; }
.badge-dt { background: #fef9c3; color: #854d0e; }
.badge-kh { background: #f3e8ff; color: #6b21a8; }
.alert-done { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; border-radius: 10px; padding: 12px 16px; }
.alert-warn { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 10px; padding: 12px 16px; }
.chart-bar-row { display: flex; align-items: center; gap: 10px; margin-bottom: 9px; font-size: .82rem; }
.chart-bar-lbl { min-width: 130px; color: #475569; text-align: right; }
.chart-bar-fill { flex: 1; height: 10px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
.chart-bar-fill .f { height: 100%; border-radius: 99px; background: linear-gradient(90deg,#05578e,#00b4d8); }
.chart-bar-val { min-width: 30px; font-weight: 700; color: #1e293b; }
</style>

<!-- Hero -->
<div class="summary-hero">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <h4><i class="fas fa-chart-pie me-2"></i>Tổng kết NCKH cá nhân</h4>
      <p><?= htmlspecialchars($currentUser['ho_ten'] ?? '') ?> &nbsp;|&nbsp; <?= htmlspecialchars($currentUser['ten_don_vi'] ?? '') ?> &nbsp;|&nbsp; Năm học: <strong><?= htmlspecialchars($namhocLabel) ?></strong></p>
    </div>
    <form method="GET" class="d-flex gap-2 align-items-center">
      <select name="year_id" class="form-select form-select-sm" style="width:150px;background:#fff1;color:#fff;border:1px solid rgba(255,255,255,.4)">
        <option value="0" <?= !$filter_year?'selected':''?>>Tất cả năm học</option>
        <?php foreach($nam_hoc_list as $nh): ?>
        <option value="<?= $nh['id'] ?>" <?= $filter_year==$nh['id']?'selected':''?> style="color:#000"><?= htmlspecialchars($nh['ten_nam_hoc']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-light btn-sm fw-bold">Xem</button>
    </form>
  </div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-val <?= $tong_duyet > 0 ? 'status-ok' : 'status-bad' ?>"><?= $tong_duyet ?></div>
    <div class="kpi-lbl">CT đã duyệt</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-val" style="color:#0284c7"><?= count($all_ct) - $tong_duyet ?></div>
    <div class="kpi-lbl">Chờ / Từ chối</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-val" style="color:#7c3aed"><?= number_format($tong_tich_luy, 2) ?></div>
    <div class="kpi-lbl">CT tích lũy</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-val" style="color:#c2410c"><?= number_format($tong_dinh_muc, 2) ?></div>
    <div class="kpi-lbl">Định mức</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-val <?= $hoan_thanh ? 'status-ok' : 'status-bad' ?>"><?= number_format($tong_final, 2) ?></div>
    <div class="kpi-lbl">CT năm học</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-val" style="color:#0f766e"><?= $cnt_isi + $cnt_scopus ?></div>
    <div class="kpi-lbl">ISI / Scopus</div>
  </div>
</div>

<!-- Status alert -->
<?php if ($tong_duyet > 0): ?>
<div class="<?= $hoan_thanh ? 'alert-done' : 'alert-warn' ?> mb-3 d-flex align-items-center gap-2">
  <i class="fas <?= $hoan_thanh ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>" style="font-size:1.3rem"></i>
  <div>
    <strong><?= $hoan_thanh ? 'Hoàn thành định mức NCKH!' : 'Chưa đủ định mức NCKH' ?></strong>
    &nbsp;— Tích lũy: <strong><?= number_format($tong_tich_luy,2) ?></strong> / Định mức: <strong><?= number_format($tong_dinh_muc,2) ?></strong>
    <?php if (!$hoan_thanh && $tong_dinh_muc > 0): ?>
    &nbsp;(còn thiếu <strong><?= number_format(max(0,$tong_dinh_muc-$tong_tich_luy),2) ?></strong>)
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <!-- Biểu đồ phân loại -->
  <div class="col-md-5">
    <div class="section-card h-100">
      <div class="sc-head"><span class="ttl"><i class="fas fa-chart-bar me-2 text-primary"></i>Phân loại công trình</span></div>
      <div class="sc-body">
        <?php
        $cats = [
          ['Bài báo quốc tế',    $cnt_bb_qt,              '#1d4ed8'],
          ['Bài báo trong nước', $cnt_bb_tn,              '#0891b2'],
          ['Tham luận HT',       $cnt_tl,                 '#16a34a'],
          ['Đề tài / Dự án',     $cnt_dt,                 '#ea580c'],
          ['ISI / Scopus',       $cnt_isi + $cnt_scopus,  '#7c3aed'],
          ['HĐGSNN tính điểm',   $cnt_tinh_diem,          '#be123c'],
        ];
        $maxv = max(array_column($cats, 1)) ?: 1;
        foreach ($cats as [$lbl, $v, $clr]):
        ?>
        <div class="chart-bar-row">
          <div class="chart-bar-lbl"><?= $lbl ?></div>
          <div class="chart-bar-fill"><div class="f" style="width:<?= round($v/$maxv*100) ?>%;background:<?= $clr ?>"></div></div>
          <div class="chart-bar-val"><?= $v ?></div>
        </div>
        <?php endforeach; ?>
        <div class="mt-3">
          <div class="progress-lg"><div class="bar" style="width:<?= $tong_dinh_muc > 0 ? min(100,round($tong_tich_luy/$tong_dinh_muc*100)) : 0 ?>%"></div></div>
          <div class="d-flex justify-content-between mt-1" style="font-size:.75rem;color:#64748b">
            <span>Tiến độ tích lũy: <strong><?= $tong_dinh_muc > 0 ? min(100,round($tong_tich_luy/$tong_dinh_muc*100)) : 0 ?>%</strong></span>
            <span><?= number_format($tong_tich_luy,2) ?> / <?= number_format($tong_dinh_muc,2) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Danh sách công trình đã duyệt -->
  <div class="col-md-7">
    <div class="section-card h-100">
      <div class="sc-head">
        <span class="ttl"><i class="fas fa-check-double me-2 text-success"></i>Công trình đã được phê duyệt (<?= $tong_duyet ?>)</span>
      </div>
      <div class="sc-body" style="max-height:340px;overflow-y:auto">
        <?php if (empty($duyet_ct)): ?>
        <div class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Chưa có công trình được phê duyệt</div>
        <?php else: ?>
        <table class="tbl-mini">
          <thead><tr><th>#</th><th>Tên sản phẩm</th><th>Loại</th><th class="text-center">Số CT</th><th class="text-center">Tích lũy</th></tr></thead>
          <tbody>
          <?php foreach($duyet_ct as $i => $ct): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($ct['ten_cong_trinh']) ?>"><?= htmlspecialchars(mb_substr($ct['ten_cong_trinh'],0,60)) ?><?= mb_strlen($ct['ten_cong_trinh'])>60?'…':'' ?></td>
            <td>
              <?php
              $lsp = $ct['loai_san_pham'] ?? '';
              if      (stripos($lsp,'bài báo')  !== false) echo '<span class="badge-loai badge-bb">Bài báo</span>';
              elseif  (stripos($lsp,'tham luận') !== false) echo '<span class="badge-loai badge-tl">Tham luận</span>';
              elseif  (stripos($lsp,'đề tài')    !== false || stripos($lsp,'dự án') !== false) echo '<span class="badge-loai badge-dt">Đề tài</span>';
              else    echo '<span class="badge-loai badge-kh">Khác</span>';
              ?>
            </td>
            <td class="text-center fw-bold"><?= $ct['so_cong_trinh'] ?></td>
            <td class="text-center fw-bold" style="color:#0284c7"><?= $ct['cong_trinh_tich_luy'] ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/gv_layout_end.php'; ?>
