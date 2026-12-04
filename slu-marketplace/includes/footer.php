</main>
<footer class="slu-footer text-center text-muted py-4 small">
  <div class="container">
    SLU Peer-to-Peer Marketplace · Saint Louis University · For enrolled students only
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php if (is_logged_in()): ?>
<script>
(() => {
  const API = '<?= url('api.php') ?>';
  const badge = document.getElementById('navUnreadBadge');
  if (!badge) return;

  let checking = false;

  async function refreshUnreadBadge() {
    if (checking || document.hidden) return;
    checking = true;
    try {
      const res = await fetch(`${API}?action=unread_count`, { credentials: 'same-origin' });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok) return;

      const count = Number(data.unread || 0);
      if (count > 0) {
        badge.textContent = String(count);
        badge.classList.remove('d-none');
      } else {
        badge.textContent = '0';
        badge.classList.add('d-none');
      }
    } catch (_) {
      // Transient shared-hosting hiccup; next tick retries
    } finally {
      checking = false;
    }
  }

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refreshUnreadBadge();
  });

  const timer = setInterval(refreshUnreadBadge, 4000);
  window.addEventListener('beforeunload', () => clearInterval(timer));
})();
</script>
<?php endif; ?>
</body>
</html>