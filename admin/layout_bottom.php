    <?php require __DIR__ . '/layout_footer.php'; ?>
  </main>
</div>

<!-- MODAL universal -->
<div class="admin-modal" id="adminDeleteModal" aria-hidden="true">
  <div class="admin-modal-backdrop" data-close></div>
  <div class="admin-modal-content" role="dialog" aria-modal="true">
    <div class="admin-modal-icon" id="modalIcon">🗑️</div>
    <h3 id="modalTitle">Konfirmo veprimin</h3>
    <p id="modalText">A jeni i sigurt?</p>
    <div class="admin-modal-actions">
      <button type="button" class="admin-btn admin-btn-ghost" data-close>Anulo</button>
      <a href="#" class="admin-btn admin-btn-danger" id="modalConfirmBtn">Po, vazhdo</a>
    </div>
  </div>
</div>

<div id="adminToastContainer"></div>

<script>
// ===== MODAL UNIVERSAL =====
(function () {
  var modal = document.getElementById('adminDeleteModal');
  if (!modal) return;
  var titleEl = document.getElementById('modalTitle');
  var textEl  = document.getElementById('modalText');
  var iconEl  = document.getElementById('modalIcon');
  var confirmBtn = document.getElementById('modalConfirmBtn');

  window.openAdminModal = function (opts) {
    titleEl.textContent = opts.title || 'Konfirmo veprimin';
    textEl.textContent  = opts.text  || 'A jeni i sigurt?';
    iconEl.textContent  = opts.icon  || '🗑️';
    confirmBtn.href     = opts.href  || '#';
    confirmBtn.className = 'admin-btn ' + (opts.danger === false ? 'admin-btn-success' : 'admin-btn-danger');
    confirmBtn.textContent = opts.confirmText || 'Po, vazhdo';
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  };

  window.closeAdminModal = function () {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  };

  modal.querySelectorAll('[data-close]').forEach(function (el) {
    el.addEventListener('click', closeAdminModal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal.classList.contains('open')) closeAdminModal();
  });
})();

// ===== TOAST =====
window.showAdminToast = function (message) {
  var c = document.getElementById('adminToastContainer');
  if (!c) return;
  var t = document.createElement('div');
  t.className = 'admin-toast';
  t.textContent = message;
  c.appendChild(t);
  setTimeout(function () { t.classList.add('show'); }, 30);
  setTimeout(function () {
    t.classList.remove('show');
    setTimeout(function () { t.remove(); }, 400);
  }, 3500);
};

// ===== KËRKIM UNIVERSAL NË TABELA =====
(function () {
  var input = document.getElementById('adminSearch');
  var filter = document.getElementById('adminFilter');
  var table = document.querySelector('.admin-table[data-filterable]');
  if (!input || !table) return;

  var rows = table.querySelectorAll('tbody tr');
  var empty = document.getElementById('adminEmpty');

  function apply() {
    var q = (input.value || '').toLowerCase().trim();
    var f = filter ? filter.value : 'all';
    var visible = 0;
    rows.forEach(function (row) {
      var text = row.textContent.toLowerCase();
      var status = row.dataset.status || '';
      var matchQ = !q || text.includes(q);
      var matchF = f === 'all' || status === f;
      var show = matchQ && matchF;
      row.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (empty) empty.hidden = visible > 0;
  }
  input.addEventListener('input', apply);
  if (filter) filter.addEventListener('change', apply);
})();
</script>
<script src="../assets/js/theme.js?v=3"></script>
<script src="nav.js?v=1"></script>
</body>
</html>
