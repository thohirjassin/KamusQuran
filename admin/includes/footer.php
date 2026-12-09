  </main>
</div>
<div id="toast" style="position:fixed;bottom:1.5rem;right:1.5rem;background:#2E7D32;color:white;padding:.6rem 1.1rem;border-radius:8px;font-size:.85rem;font-weight:600;z-index:9999;transform:translateY(80px);opacity:0;transition:all .4s cubic-bezier(.34,1.56,.64,1);box-shadow:0 4px 16px rgba(0,0,0,.2)"></div>
<script>
function showToast(msg, type='success') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.style.background = type==='danger' ? '#C62828' : '#2E7D32';
  t.style.transform = 'translateY(0)'; t.style.opacity = '1';
  setTimeout(() => { t.style.transform = 'translateY(80px)'; t.style.opacity = '0'; }, 2800);
}
function confirmDelete(msg, action) {
  if (confirm(msg || 'Yakin ingin menghapus?')) {
    if (typeof action === 'string') location.href = action;
    else if (typeof action === 'function') action();
  }
}
</script>
</body>
</html>
