  </div><!-- /.admin-content -->
</div><!-- /.admin-main -->
</div><!-- /.admin-layout -->

<div class="admin-toast" id="adminToast"></div>

<!-- Hidden form used for every destructive action (POST + CSRF instead of GET links) -->
<form id="adminActionForm" method="post" style="display:none">
  <?= csrf_field() ?>
  <input type="hidden" name="_do"><input type="hidden" name="_id"><input type="hidden" name="_val">
</form>

<div class="modal-overlay-admin" id="deleteModal">
  <div class="modal-admin" style="max-width:420px">
    <div class="modal-admin-header"><span class="modal-admin-title">Delete record?</span><button class="modal-admin-close" onclick="closeDeleteModal()" aria-label="Close">×</button></div>
    <div class="modal-admin-body"><p style="font-size:.92rem;color:var(--gray-600)">You're about to delete <strong id="deleteModalName"></strong>. This can't be undone.</p></div>
    <div class="modal-admin-footer"><button class="btn-admin btn-outline-admin" onclick="closeDeleteModal()">Cancel</button><button class="btn-admin btn-danger" id="deleteConfirmBtn">Delete</button></div>
  </div>
</div>

<script nonce="<?= CSP_NONCE ?>">
function adminPost(page, action, id, value) {
  const f = document.getElementById('adminActionForm');
  f.action = page;
  f._do.value = action; f._id.value = id; f._val.value = value || '';
  f.submit();
}
function confirmDelete(page, id, name) {
  document.getElementById('deleteModalName').textContent = name || 'this record';
  document.getElementById('deleteConfirmBtn').onclick = () => adminPost(page, 'delete', id);
  document.getElementById('deleteModal').classList.add('open');
}
function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('open'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
function adminToast(msg, type = 'success') {
  const t = document.getElementById('adminToast');
  t.className = 'admin-toast ' + type; t.textContent = msg; t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3500);
}
function initTableSearch(inputId, tableId) {
  const inp = document.getElementById(inputId); if (!inp) return;
  inp.addEventListener('input', function () { const q = this.value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none'); });
}
(function(){ const t=document.getElementById('idleTimer'); if(!t) return; let left=+t.dataset.left;
  const tick=()=>{ left--; if(left<=0){ location.href='login.php'; return; } t.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0'); t.parentElement.classList.toggle('warn', left<300); };
  setInterval(tick,1000); })();
document.querySelectorAll('.bar i, .ring').forEach(el=>el.classList.add('go'));
document.querySelectorAll('.alert').forEach(a => setTimeout(() => { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(() => a.remove(), 500); }, 5000));
</script>
</body>
</html>
