<?php
// giaovien/hosocanhan.php
require_once '../includes/config.php';
$page_title = 'Hồ sơ cá nhân';
require_once '../includes/gv_layout.php';
$db  = getDB();
$uid = $_SESSION['user_id'];
$me  = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update_info') {
        $ho_ten = clean($_POST['ho_ten'] ?? '');
        $email  = clean($_POST['email'] ?? '');
        $sdt    = clean($_POST['so_dien_thoai'] ?? '');
        $chucvu = clean($_POST['chuc_vu'] ?? '');
        $hocvi  = clean($_POST['hoc_vi'] ?? '');
        $hocham = clean($_POST['hoc_ham'] ?? '');
        $don_vi = intval($_POST['don_vi_id'] ?? 0);
        if (!$ho_ten) jsonResponse(false, 'Họ tên không được trống.');
        $db->prepare("UPDATE nguoi_dung SET ho_ten=?,email=?,so_dien_thoai=?,chuc_vu=?,hoc_vi=?,hoc_ham=?,don_vi_id=? WHERE id=?")
           ->execute([$ho_ten,$email,$sdt,$chucvu,$hocvi,$hocham,$don_vi?:null,$uid]);
        $_SESSION['ho_ten'] = $ho_ten;
        jsonResponse(true, 'Cập nhật hồ sơ thành công!');
    }

    if ($action === 'change_pass') {
        $old = $_POST['old_pass'] ?? '';
        $new = $_POST['new_pass'] ?? '';
        $cf  = $_POST['confirm_pass'] ?? '';
        if (md5($old) !== $me['mat_khau']) jsonResponse(false, 'Mật khẩu hiện tại không đúng.');
        if (strlen($new) < 6) jsonResponse(false, 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        if ($new !== $cf)  jsonResponse(false, 'Mật khẩu xác nhận không khớp.');
        $db->prepare("UPDATE nguoi_dung SET mat_khau=MD5(?) WHERE id=?")->execute([$new,$uid]);
        jsonResponse(true, 'Đổi mật khẩu thành công! Hãy đăng nhập lại.');
    }

    if ($action === 'upload_avatar') {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK)
            jsonResponse(false, 'Lỗi tải file ảnh.');
        $file    = $_FILES['avatar'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($file['type'],$allowed)) jsonResponse(false, 'Chỉ chấp nhận JPG, PNG, GIF, WEBP.');
        if ($file['size'] > 2*1024*1024) jsonResponse(false, 'File ảnh không được vượt quá 2MB.');
        $uploadDir = __DIR__.'/../uploads/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir,0755,true);
        $ext   = pathinfo($file['name'],PATHINFO_EXTENSION);
        $fname = 'avatar_'.$uid.'_'.time().'.'.$ext;
        move_uploaded_file($file['tmp_name'],$uploadDir.$fname);
        $avatarUrl = '../uploads/avatars/'.$fname;
        $db->prepare("UPDATE nguoi_dung SET avatar=? WHERE id=?")->execute([$avatarUrl,$uid]);
        jsonResponse(true,'Cập nhật ảnh đại diện thành công!',['avatar'=>$avatarUrl]);
    }

    if ($action === 'save_trangthai') {
        $nhid  = intval($_POST['nam_hoc_id'] ?? 0);
        $loai  = trim($_POST['loai_trang_thai'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $nd_bd = $_POST['ngay_bat_dau'] ?: null;
        $nd_kt = $_POST['ngay_ket_thuc'] ?: null;
        $mien  = isset($_POST['duoc_mien_nckh']) ? 1 : 0;
        $allowed = ['nghi_thai_san','nuoi_con_nho','di_hoc_mien_nckh','hoan_thanh_dinh_muc','khac'];
        if (!$nhid || !in_array($loai,$allowed)) jsonResponse(false,'Dữ liệu không hợp lệ.');
        $chk = $db->prepare("SELECT id FROM trang_thai_gv WHERE nguoi_dung_id=? AND nam_hoc_id=? AND loai_trang_thai=?");
        $chk->execute([$uid,$nhid,$loai]);
        $exist = $chk->fetch();
        if ($exist) {
            $db->prepare("UPDATE trang_thai_gv SET mo_ta=?,ngay_bat_dau=?,ngay_ket_thuc=?,duoc_mien_nckh=? WHERE id=?")
               ->execute([$mo_ta,$nd_bd,$nd_kt,$mien,$exist['id']]);
            jsonResponse(true,'Đã cập nhật trạng thái!');
        } else {
            $db->prepare("INSERT INTO trang_thai_gv (nguoi_dung_id,nam_hoc_id,loai_trang_thai,mo_ta,ngay_bat_dau,ngay_ket_thuc,duoc_mien_nckh) VALUES (?,?,?,?,?,?,?)")
               ->execute([$uid,$nhid,$loai,$mo_ta,$nd_bd,$nd_kt,$mien]);
            jsonResponse(true,'Đã lưu trạng thái năm học!');
        }
    }

    if ($action === 'delete_trangthai') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM trang_thai_gv WHERE id=? AND nguoi_dung_id=?")->execute([$id,$uid]);
        jsonResponse(true,'Đã xóa.');
    }
}

$donvi_list   = $db->query("SELECT * FROM don_vi ORDER BY ten_don_vi")->fetchAll();
$nam_hoc_list = $db->query("SELECT * FROM nam_hoc ORDER BY ngay_bat_dau DESC")->fetchAll();
$stmt_tt = $db->prepare("SELECT tt.*,nh.ten_nam_hoc FROM trang_thai_gv tt LEFT JOIN nam_hoc nh ON tt.nam_hoc_id=nh.id WHERE tt.nguoi_dung_id=? ORDER BY nh.ngay_bat_dau DESC,tt.loai_trang_thai");
$stmt_tt->execute([$uid]);
$my_tt = $stmt_tt->fetchAll();
$v = fn($f,$d='') => htmlspecialchars($me[$f] ?? $d);
$loai_options = [
    'nghi_thai_san'       => ['label'=>'Nghỉ thai sản',            'icon'=>'fa-baby',           'color'=>'#e11d48','bg'=>'#fff1f2'],
    'nuoi_con_nho'        => ['label'=>'Nuôi con nhỏ (sau sinh)',  'icon'=>'fa-child',          'color'=>'#0891b2','bg'=>'#ecfeff'],
    'di_hoc_mien_nckh'    => ['label'=>'Đi học – Miễn giờ NCKH',  'icon'=>'fa-graduation-cap', 'color'=>'#7c3aed','bg'=>'#f5f3ff'],
    'hoan_thanh_dinh_muc' => ['label'=>'Hoàn thành định mức NCKH','icon'=>'fa-check-circle',   'color'=>'#16a34a','bg'=>'#f0fdf4'],
    'khac'                => ['label'=>'Tình trạng khác',          'icon'=>'fa-ellipsis-h',     'color'=>'#78716c','bg'=>'#fafaf9'],
];
$nh_hien = $nam_hoc_list[0] ?? null;
$tt_hien = array_filter($my_tt, fn($t) => $t['nam_hoc_id'] == ($nh_hien['id']??0));
?>
<style>
.hoso-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px}
.hoso-tab{padding:7px 18px;border-radius:8px;font-weight:700;font-size:.82rem;border:none;cursor:pointer;background:#e2e8f0;color:#475569;transition:all .2s}
.hoso-tab.active{background:#05578e;color:#fff}
.hoso-pane{display:none}.hoso-pane.active{display:block}
.tt-card{background:#fff;border-radius:10px;border:1px solid #e2e8f0;padding:14px 16px;margin-bottom:10px;display:flex;align-items:flex-start;gap:12px}
.tt-icon{width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0}
.tt-body{flex:1;min-width:0}
.tt-label{font-weight:700;font-size:.85rem;color:#1e293b;margin-bottom:2px}
.tt-meta{font-size:.75rem;color:#64748b}
.tt-del{padding:4px 9px;border-radius:6px;background:#fee2e2;color:#dc2626;border:none;cursor:pointer;font-size:.75rem;font-weight:600;flex-shrink:0}
.form-label-sm{font-size:.78rem;font-weight:600;color:#475569;margin-bottom:3px;display:block}
.info-note{background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px 14px;font-size:.78rem;color:#1e40af;margin-bottom:16px}
.badge-tt{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:99px;font-size:.72rem;font-weight:700}
</style>
<div class="ph"><h3><i class="fas fa-user-circle me-2 text-primary"></i>Hồ sơ cá nhân</h3></div>
<div class="row g-3">
  <div class="col-lg-3">
    <div class="gv-card text-center" style="padding:28px">
      <div style="position:relative;width:110px;height:110px;margin:0 auto 16px">
        <img id="avatarImg" src="<?= $me['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($me['ho_ten']).'&background=05578e&color=fff&size=110' ?>"
             style="width:110px;height:110px;border-radius:50%;border:3px solid #00b4d8;object-fit:cover" alt="Avatar"/>
        <label for="avatarInput" style="position:absolute;bottom:4px;right:4px;width:32px;height:32px;background:#05578e;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid white;font-size:.82rem">
          <i class="fas fa-camera"></i></label>
        <input type="file" id="avatarInput" accept="image/*" hidden/>
      </div>
      <h6 class="fw-bold mb-1"><?= $v('ho_ten') ?></h6>
      <p class="text-muted small mb-1"><?= $v('chuc_vu') ?: 'Giảng viên' ?></p>
      <p class="text-muted small mb-2"><?= $v('ten_don_vi') ?: '--' ?></p>
      <?php if ($tt_hien): foreach(array_slice(array_values($tt_hien),0,2) as $tt):
        $ll=$loai_options[$tt['loai_trang_thai']]??['label'=>$tt['loai_trang_thai'],'color'=>'#666','bg'=>'#f9f9f9','icon'=>'fa-tag']; ?>
      <span class="badge-tt mb-1" style="background:<?=$ll['bg']?>;color:<?=$ll['color']?>"><i class="fas <?=$ll['icon']?>" style="font-size:10px"></i><?=$ll['label']?></span><br>
      <?php endforeach; else: ?>
      <span class="badge-tt" style="background:#f0fdf4;color:#16a34a"><i class="fas fa-check-circle" style="font-size:10px"></i>Đang công tác</span>
      <?php endif; ?>
      <hr/>
      <div class="text-start small">
        <div class="text-muted mb-1">Email:</div><div class="fw-bold mb-2" style="word-break:break-all"><?=$v('email')?:'-'?></div>
        <div class="text-muted mb-1">Điện thoại:</div><div class="fw-bold mb-2"><?=$v('so_dien_thoai')?:'-'?></div>
        <div class="text-muted mb-1">Tên đăng nhập:</div><div class="fw-bold"><?=$v('ten_dang_nhap')?></div>
      </div>
    </div>
  </div>
  <div class="col-lg-9">
    <div class="gv-card">
      <div class="card-head">
        <div class="hoso-tabs">
          <button class="hoso-tab active" onclick="switchHosoTab('info',this)"><i class="fas fa-id-card me-1"></i>Thông tin cá nhân</button>
          <button class="hoso-tab" onclick="switchHosoTab('trangthai',this)"><i class="fas fa-user-tag me-1"></i>Trạng thái năm học <span id="tt-count-badge" style="background:#0369a1;color:#fff;border-radius:99px;padding:1px 7px;font-size:.7rem;margin-left:4px"><?=count($my_tt)?></span></button>
          <button class="hoso-tab" onclick="switchHosoTab('pass',this)"><i class="fas fa-key me-1"></i>Đổi mật khẩu</button>
        </div>
      </div>
      <div class="card-bd">

        <!-- TAB: Thông tin -->
        <div id="pane-info" class="hoso-pane active">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Mã GV</label><input class="form-control" value="GV<?=str_pad($uid,4,'0',STR_PAD_LEFT)?>" readonly style="background:#f8fafc"/></div>
            <div class="col-md-6"><label class="form-label">Họ và tên *</label><input class="form-control" id="p-hoten" value="<?=$v('ho_ten')?>"/></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" id="p-email" value="<?=$v('email')?>"/></div>
            <div class="col-md-6"><label class="form-label">Số điện thoại</label><input class="form-control" id="p-sdt" value="<?=$v('so_dien_thoai')?>"/></div>
            <div class="col-md-4"><label class="form-label">Chức vụ</label><input class="form-control" id="p-chucvu" value="<?=$v('chuc_vu')?>"/></div>
            <div class="col-md-4"><label class="form-label">Học hàm</label><input class="form-control" id="p-hocham" value="<?=$v('hoc_ham')?>" placeholder="PGS, GS..."/></div>
            <div class="col-md-4"><label class="form-label">Học vị</label>
              <select class="form-select" id="p-hocvi">
                <?php foreach(['','Cử nhân','Thạc sĩ','Tiến sĩ','PGS.TS'] as $opt): ?>
                <option value="<?=$opt?>" <?=($me['hoc_vi']??'')===$opt?'selected':''?>><?=$opt?:'-- Chọn --'?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label">Khoa / Đơn vị</label>
              <select class="form-select" id="p-donvi">
                <option value="">-- Chọn đơn vị --</option>
                <?php foreach($donvi_list as $dv): ?>
                <option value="<?=$dv['id']?>" <?=($me['don_vi_id']??'')==$dv['id']?'selected':''?>><?=htmlspecialchars($dv['ten_don_vi'])?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <button class="btn-gv mt-4" onclick="updateInfo()"><i class="fas fa-save me-1"></i>Lưu thông tin</button>
        </div>

        <!-- TAB: Trạng thái năm học -->
        <div id="pane-trangthai" class="hoso-pane">
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <div style="background:#f8fafc;border-radius:10px;padding:16px;border:1px solid #e2e8f0">
                <div class="fw-bold mb-3" style="font-size:.88rem;color:#1e293b"><i class="fas fa-plus-circle me-1 text-primary"></i>Thêm trạng thái</div>
                <div class="mb-2">
                  <label class="form-label-sm">Năm học *</label>
                  <select class="form-select form-select-sm" id="tt-namhoc">
                    <?php foreach($nam_hoc_list as $nh): ?>
                    <option value="<?=$nh['id']?>"><?=htmlspecialchars($nh['ten_nam_hoc'])?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label-sm">Loại trạng thái *</label>
                  <select class="form-select form-select-sm" id="tt-loai" onchange="updateMienHint()">
                    <?php foreach($loai_options as $k=>$ll): ?>
                    <option value="<?=$k?>"><?=$ll['label']?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label-sm">Mô tả chi tiết</label>
                  <textarea class="form-control form-control-sm" id="tt-mota" rows="2" placeholder="VD: Nghỉ từ 01/01/2026 đến 01/04/2026..."></textarea>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label-sm">Từ ngày</label><input type="date" class="form-control form-control-sm" id="tt-ngaybd"></div>
                  <div class="col-6"><label class="form-label-sm">Đến ngày</label><input type="date" class="form-control form-control-sm" id="tt-ngaykt"></div>
                </div>
                <div class="mb-3 form-check" id="mien-row">
                  <input type="checkbox" class="form-check-input" id="tt-mien">
                  <label class="form-check-label" for="tt-mien" style="font-size:.8rem">Được miễn định mức giờ NCKH năm này</label>
                </div>
                <button class="btn btn-primary btn-sm w-100 fw-bold" onclick="saveTrangThai()"><i class="fas fa-save me-1"></i>Lưu</button>
              </div>
            </div>
            <div class="col-md-7">
              <div class="fw-bold mb-2" style="font-size:.88rem;color:#1e293b">
                <i class="fas fa-list me-1 text-primary"></i>Trạng thái đã khai
                <span id="tt-count-text" style="font-weight:400;color:#64748b;font-size:.8rem">(<?=count($my_tt)?> mục)</span>
              </div>
              <div id="tt-list" style="max-height:360px;overflow-y:auto">
                <?php if(empty($my_tt)): ?>
                <div style="text-align:center;padding:28px;color:#94a3b8;font-size:.85rem"><i class="fas fa-inbox fa-2x d-block mb-2"></i>Chưa có trạng thái nào</div>
                <?php else: foreach($my_tt as $tt):
                  $ll=$loai_options[$tt['loai_trang_thai']]??['label'=>$tt['loai_trang_thai'],'color'=>'#666','bg'=>'#f9f9f9','icon'=>'fa-tag']; ?>
                <div class="tt-card" id="ttrow-<?=$tt['id']?>">
                  <div class="tt-icon" style="background:<?=$ll['bg']?>;color:<?=$ll['color']?>"><i class="fas <?=$ll['icon']?>"></i></div>
                  <div class="tt-body">
                    <div class="tt-label"><?=$ll['label']?></div>
                    <div class="tt-meta">
                      <span class="fw-bold" style="color:#0369a1"><?=htmlspecialchars($tt['ten_nam_hoc']??'')?></span>
                      <?php if($tt['mo_ta']): ?>&nbsp;·&nbsp;<?=htmlspecialchars(mb_substr($tt['mo_ta'],0,60))?><?php endif; ?>
                      <?php if($tt['ngay_bat_dau']): ?><br><i class="fas fa-calendar-alt me-1"></i><?=date('d/m/Y',strtotime($tt['ngay_bat_dau']))?><?=$tt['ngay_ket_thuc']?' → '.date('d/m/Y',strtotime($tt['ngay_ket_thuc'])):''?><?php endif; ?>
                      <?php if($tt['duoc_mien_nckh']): ?>&nbsp;<span style="color:#16a34a;font-size:.72rem"><i class="fas fa-check-circle"></i> Miễn định mức</span><?php endif; ?>
                    </div>
                  </div>
                  <button class="tt-del" onclick="deleteTrangThai(<?=$tt['id']?>,'ttrow-<?=$tt['id']?>')"><i class="fas fa-trash"></i></button>
                </div>
                <?php endforeach; endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- TAB: Đổi mật khẩu -->
        <div id="pane-pass" class="hoso-pane">
          <div class="mb-3"><label class="form-label">Mật khẩu hiện tại *</label><input type="password" class="form-control" id="p-old"/></div>
          <div class="mb-3"><label class="form-label">Mật khẩu mới *</label><input type="password" class="form-control" id="p-new" placeholder="Tối thiểu 6 ký tự"/></div>
          <div class="mb-4"><label class="form-label">Xác nhận mật khẩu mới *</label><input type="password" class="form-control" id="p-cf"/></div>
          <button class="btn btn-danger px-4" onclick="changePass()"><i class="fas fa-key me-1"></i>Đổi mật khẩu</button>
        </div>

      </div>
    </div>
  </div>
</div>
<?php
$extra_script = <<<'JS'
<script>
function $(id){return document.getElementById(id);}
function switchHosoTab(pane,btn){
  document.querySelectorAll('.hoso-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.hoso-tab').forEach(b=>b.classList.remove('active'));
  $('pane-'+pane).classList.add('active');
  btn.classList.add('active');
}
async function updateInfo(){
  const res=await postData('hosocanhan.php',{action:'update_info',ho_ten:$('p-hoten').value,email:$('p-email').value,so_dien_thoai:$('p-sdt').value,chuc_vu:$('p-chucvu').value,hoc_ham:$('p-hocham').value,hoc_vi:$('p-hocvi').value,don_vi_id:$('p-donvi').value});
  showToast(res.message,res.success?'':'error');
}
async function changePass(){
  const res=await postData('hosocanhan.php',{action:'change_pass',old_pass:$('p-old').value,new_pass:$('p-new').value,confirm_pass:$('p-cf').value});
  if(res.success){showToast(res.message);setTimeout(()=>{window.location.href='../dangthoat.php';},2000);}
  else showToast(res.message,'error');
}
document.getElementById('avatarInput').addEventListener('change',async function(){
  const file=this.files[0];if(!file)return;
  const form=new FormData();form.append('action','upload_avatar');form.append('avatar',file);
  const res=await fetch('hosocanhan.php',{method:'POST',body:form}).then(r=>r.json());
  if(res.success){$('avatarImg').src=res.avatar+'?t='+Date.now();document.getElementById('sidebarAvatar').src=res.avatar+'?t='+Date.now();showToast(res.message);}
  else showToast(res.message,'error');
});
const LOAI_LABELS={
  nghi_thai_san:{label:'Nghỉ thai sản',icon:'fa-baby',color:'#e11d48',bg:'#fff1f2'},
  nuoi_con_nho:{label:'Nuôi con nhỏ (sau sinh)',icon:'fa-child',color:'#0891b2',bg:'#ecfeff'},
  di_hoc_mien_nckh:{label:'Đi học – Miễn giờ NCKH',icon:'fa-graduation-cap',color:'#7c3aed',bg:'#f5f3ff'},
  hoan_thanh_dinh_muc:{label:'Hoàn thành định mức NCKH',icon:'fa-check-circle',color:'#16a34a',bg:'#f0fdf4'},
  khac:{label:'Tình trạng khác',icon:'fa-ellipsis-h',color:'#78716c',bg:'#fafaf9'}
};
function updateMienHint(){
  const loai=$('tt-loai').value;
  const auto=['nghi_thai_san','nuoi_con_nho','di_hoc_mien_nckh'];
  $('tt-mien').checked=auto.includes(loai);
  $('mien-row').style.opacity=auto.includes(loai)?'0.6':'1';
}
async function saveTrangThai(){
  const loai=$('tt-loai').value;
  const mien=$('tt-mien').checked;
  const payload={action:'save_trangthai',nam_hoc_id:$('tt-namhoc').value,loai_trang_thai:loai,mo_ta:$('tt-mota').value,ngay_bat_dau:$('tt-ngaybd').value,ngay_ket_thuc:$('tt-ngaykt').value};
  if(mien) payload.duoc_mien_nckh='1';
  const res=await postData('hosocanhan.php',payload);
  if(!res.success){showToast(res.message,'error');return;}
  const ll=LOAI_LABELS[loai]||{label:loai,icon:'fa-tag',color:'#666',bg:'#f9f9f9'};
  const nh=$('tt-namhoc').options[$('tt-namhoc').selectedIndex].text;
  const nd1=$('tt-ngaybd').value,nd2=$('tt-ngaykt').value,mo=$('tt-mota').value;
  const empty=document.querySelector('#tt-list [class]');
  const list=$('tt-list');
  // Remove empty state
  if(list.innerHTML.includes('Chưa có')) list.innerHTML='';
  const div=document.createElement('div');
  div.className='tt-card';div.id='ttrow-new-'+Date.now();
  div.innerHTML=`<div class="tt-icon" style="background:${ll.bg};color:${ll.color}"><i class="fas ${ll.icon}"></i></div>
    <div class="tt-body"><div class="tt-label">${ll.label}</div>
    <div class="tt-meta"><span class="fw-bold" style="color:#0369a1">${nh}</span>${mo?' · '+mo.slice(0,60):''}${nd1?'<br><i class="fas fa-calendar-alt me-1"></i>'+nd1+(nd2?' → '+nd2:''):''}${mien?' <span style="color:#16a34a;font-size:.72rem"><i class="fas fa-check-circle"></i> Miễn định mức</span>':''}</div></div>
    <button class="tt-del" onclick="this.closest('.tt-card').remove();updateBadge(-1)"><i class="fas fa-trash"></i></button>`;
  list.prepend(div);
  $('tt-mota').value='';$('tt-ngaybd').value='';$('tt-ngaykt').value='';$('tt-mien').checked=false;
  updateBadge(1);showToast(res.message);
}
function updateBadge(delta){
  const b=$('tt-count-badge'),t=$('tt-count-text');
  const n=Math.max(0,parseInt(b.textContent||'0')+delta);
  b.textContent=n;t.textContent='('+n+' mục)';
}
async function deleteTrangThai(id,rowId){
  if(!confirm('Xóa trạng thái này?'))return;
  const res=await postData('hosocanhan.php',{action:'delete_trangthai',id:id});
  if(res.success){document.getElementById(rowId)?.remove();updateBadge(-1);showToast(res.message);}
  else showToast(res.message,'error');
}
</script>
JS;
require_once '../includes/gv_layout_end.php'; ?>