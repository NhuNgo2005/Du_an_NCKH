  </div><!-- end #content -->
</div><!-- end #main -->

<!-- Confirm Modal dùng chung -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
    <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden">
      <div class="modal-header border-0 pb-0 pt-4 px-4">
        <div style="width:48px;height:48px;border-radius:50%;background:#fff7ed;display:flex;align-items:center;justify-content:center;margin:0 auto">
          <i class="fas fa-question-circle" style="font-size:1.5rem;color:#f59e0b"></i>
        </div>
      </div>
      <div class="modal-body text-center px-4 pt-2 pb-2">
        <h6 class="fw-bold mb-2" style="font-size:1rem">Xác nhận thao tác</h6>
        <p id="confirmModalMsg" class="text-muted mb-0" style="font-size:.9rem"></p>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 gap-2 justify-content-center">
        <button type="button" class="btn btn-light px-4" style="border-radius:10px" data-bs-dismiss="modal">Hủy</button>
        <button type="button" id="confirmModalOk" class="btn btn-primary px-4" style="border-radius:10px;background:#05578e;border:none">Xác nhận</button>
      </div>
    </div>
  </div>
</div>

<!-- Toast container -->
<div class="toast-wrap" id="toastWrap"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showToast(msg, type = 'success') {
  const wrap = document.getElementById('toastWrap');
  const el = document.createElement('div');
  el.className = `toast-item ${type}`;
  const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
  el.innerHTML = `<i class="fas ${icons[type]||'fa-info-circle'}"></i>${msg}`;
  wrap.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

// ===== Confirm với Bootstrap modal =====
let _confirmCallback = null;
function confirmAction(msg, callback) {
  _confirmCallback = callback;
  document.getElementById('confirmModalMsg').textContent = msg;
  new bootstrap.Modal(document.getElementById('confirmModal')).show();
}
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('confirmModalOk')?.addEventListener('click', () => {
    bootstrap.Modal.getInstance(document.getElementById('confirmModal'))?.hide();
    if (_confirmCallback) { _confirmCallback(); _confirmCallback = null; }
  });
});

// ===== AJAX helper =====
async function postData(url, data) {
  const form = new FormData();
  for (const k in data) form.append(k, data[k]);
  const res = await fetch(url, { method: 'POST', body: form });
  return res.json();
}
</script>
<?= $extra_script ?? '' ?>
</body>
</html>
