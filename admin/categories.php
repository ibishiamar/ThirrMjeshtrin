<?php
declare(strict_types=1);
require __DIR__ . '/../config.php';

$admin = requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}

// ---------------------------------------------------------
// TRAJTO POST: Shto kategori të re
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $slug    = trim((string)($_POST['slug'] ?? ''));
    $nameSq  = trim((string)($_POST['name_sq'] ?? ''));
    $nameSr  = trim((string)($_POST['name_sr'] ?? ''));
    $icon    = trim((string)($_POST['icon'] ?? ''));
    $emoji   = trim((string)($_POST['emoji'] ?? ''));
    $sort    = (int)($_POST['sort_order'] ?? 0);

    if ($slug === '' || $nameSq === '' || $nameSr === '') {
        $error = 'Slug, emri shqip dhe emri serbisht janë të detyrueshëm.';
    } elseif (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
        $error = 'Slug duhet të përmbajë vetëm shkronja të vogla, numra dhe viza (-).';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $error = 'Ky slug ekziston tashmë. Zgjidh një slug tjetër.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO categories (slug, name_sq, name_sr, icon, emoji, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $slug, $nameSq, $nameSr,
                    $icon !== '' ? $icon : null,
                    $emoji !== '' ? $emoji : null,
                    $sort
                ]);
                $_SESSION['cat_success'] = 'Kategoria u shtua me sukses!';
                header('Location: categories.php');
                exit;
            } catch (Throwable $e) {
                $error = 'Gabim: ' . $e->getMessage();
            }
        }
    }
}

// ---------------------------------------------------------
// TRAJTO POST: Fshi kategori
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int)($_POST['id'] ?? 0);
    if ($delId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM artisan_profiles WHERE category_id = ?");
            $stmt->execute([$delId]);
            $inUse = (int)$stmt->fetchColumn();

            if ($inUse > 0) {
                $error = "Kjo kategori përdoret nga $inUse profile mjeshtrash. Nuk mund të fshihet.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$delId]);
                $_SESSION['cat_success'] = 'Kategoria u fshi me sukses!';
                header('Location: categories.php');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Gabim gjatë fshirjes: ' . $e->getMessage();
        }
    }
}

// ---------------------------------------------------------
// TRAJTO POST: Aktivizo / Çaktivizo
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $toggleId = (int)($_POST['id'] ?? 0);
    if ($toggleId > 0) {
        $stmt = $pdo->prepare("UPDATE categories SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$toggleId]);
        $_SESSION['cat_success'] = 'Statusi i kategorisë u ndryshua.';
        header('Location: categories.php');
        exit;
    }
}

// ---------------------------------------------------------
// Merr të gjitha kategoritë
// ---------------------------------------------------------
$categories = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM artisan_profiles ap WHERE ap.category_id = c.id) AS usage_count
    FROM categories c
    ORDER BY c.sort_order ASC, c.id ASC
")->fetchAll();

$categoryIconFallbacks = [
    'zap' => '⚡', 'droplet' => '💧', 'droplets' => '💧', 'wrench' => '🔧',
    'brick-wall' => '🧱', 'paint-roller' => '🎨', 'hammer' => '🔨', 'flame' => '🔥',
    'wind' => '🌬️', 'car' => '🚗', 'car-front' => '🚙', 'sparkles' => '✨',
    'leaf' => '🌿', 'package' => '📦', 'plug' => '🔌', 'building-2' => '🏗️',
    'briefcase' => '💼', 'coffee' => '☕', 'utensils' => '🍽️', 'bed' => '🛏️',
    'scissors' => '✂️', 'pill' => '💊', 'paw-print' => '🐾', 'scale' => '⚖️',
    'calculator' => '🧮', 'plane' => '✈️', 'truck' => '🚚', 'camera' => '📷',
    'dumbbell' => '🏋️', 'graduation-cap' => '🎓', 'baby' => '👶', 'sofa' => '🛋️',
    'construction' => '🏗️', 'waves' => '🌊', 'music-2' => '🎵', 'calendar' => '📅',
    'shield' => '🛡️', 'users' => '👥', 'languages' => '🌐', 'stamp' => '📜',
    'megaphone' => '📢', 'share-2' => '📱', 'pen-tool' => '✍️', 'palette' => '🖌️',
    'code' => '💻', 'smartphone' => '📱', 'search' => '🔍', 'printer' => '🖨️',
    'signpost' => '🪧', 'bike' => '🚲', 'recycle' => '♻️', 'thermometer-sun' => '🔥',
];

// Statistika
$totalCats   = count($categories);
$activeCats  = count(array_filter($categories, fn($c) => (int)$c['is_active'] === 1));
$usedCats    = count(array_filter($categories, fn($c) => (int)$c['usage_count'] > 0));
$inactiveCats = $totalCats - $activeCats;

$success = $_SESSION['cat_success'] ?? '';
unset($_SESSION['cat_success']);
$pageTitle = 'Kategoritë';
?>
<!doctype html>
<html lang="sq">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<title>Kategoritë — Admin · ThirrMjeshtrin</title>
<script>
(function () {
  var t = localStorage.getItem('theme') || 'light';
  if (t === 'dark') document.documentElement.classList.add('dark');
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="assets/css/admin.css?v=19">
</head>
<body class="admin-body">

<div class="admin-layout">

  <!-- SIDEBAR -->
  <aside class="admin-sidebar">
   <div class="admin-sidebar-head">
     <div class="admin-brand">
       <img src="../assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="admin-brand-logo">
     </div>
     <button type="button" class="admin-nav-toggle" aria-label="Hap navigimin" aria-expanded="false" aria-controls="adminNav">
       <span></span><span></span><span></span>
     </button>
   </div>
    <nav class="admin-nav" id="adminNav">
      <a href="admin.php">📊 Dashboard</a>
      <a href="users.php">👥 Përdoruesit</a>
      <a href="listings.php">🔧 Mjeshtrit</a>
      <a href="categories.php" class="active">📂 Kategoritë</a>
      <a href="logoutadmin.php">🚪 Dil</a>
      <button type="button" id="themeToggle" class="admin-nav-theme theme-toggle" aria-label="Kalo ne night mode" title="Kalo ne night mode" aria-pressed="false">
        <span class="theme-icon" aria-hidden="true">🌙</span><span class="theme-label">Night mode</span>
      </button>
    </nav>

    <div class="admin-sidebar-footer">
      <div class="admin-mini-profile">
        <div class="admin-mini-avatar">A</div>
        <div>
          <strong><?= e($admin['first_name'] ?? 'Admin') ?></strong>
          <small>Administrator</small>
        </div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="admin-main">

    <!-- HEADER -->
    <header class="admin-header">
      <div>
        <span class="admin-eyebrow">Menaxhim</span>
        <h1>📂 Kategoritë e shërbimeve</h1>
        <p class="admin-header-sub">Shto, ndrysho statusin ose fshi kategoritë që shfaqen në ballinë.</p>
      </div>
      <button type="button" class="admin-btn admin-btn-primary" id="toggleAddForm">
        ➕ Shto kategori të re
      </button>
    </header>

    <!-- ALERTS -->
    <?php if ($error !== ''): ?>
      <div class="admin-alert admin-alert-error">
        <span>⚠️</span> <?= e($error) ?>
      </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
      <div class="admin-alert admin-alert-success">
        <span>✅</span> <?= e($success) ?>
      </div>
    <?php endif; ?>

    <!-- STATS -->
    <section class="admin-stats-grid">
      <div class="admin-stat-card">
        <div class="admin-stat-icon">📂</div>
        <div>
          <span class="admin-stat-label">Gjithsej</span>
          <strong class="admin-stat-value"><?= $totalCats ?></strong>
        </div>
      </div>
      <div class="admin-stat-card admin-stat-success">
        <div class="admin-stat-icon">✅</div>
        <div>
          <span class="admin-stat-label">Aktive</span>
          <strong class="admin-stat-value"><?= $activeCats ?></strong>
        </div>
      </div>
      <div class="admin-stat-card admin-stat-info">
        <div class="admin-stat-icon">🔧</div>
        <div>
          <span class="admin-stat-label">Në përdorim</span>
          <strong class="admin-stat-value"><?= $usedCats ?></strong>
        </div>
      </div>
      <div class="admin-stat-card admin-stat-muted">
        <div class="admin-stat-icon">⏸️</div>
        <div>
          <span class="admin-stat-label">Joaktive</span>
          <strong class="admin-stat-value"><?= $inactiveCats ?></strong>
        </div>
      </div>
    </section>

    <!-- FORMA E SHTIMIT (COLLAPSIBLE) -->
    <section class="admin-card admin-add-card" id="addCategoryCard">
      <div class="admin-card-head">
        <h2 class="admin-card-title">➕ Shto kategori të re</h2>
        <button type="button" class="admin-btn admin-btn-sm admin-btn-ghost" id="closeAddForm">✕ Mbyll</button>
      </div>
      <form method="post" class="admin-form-grid" novalidate>
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add">

        <div class="admin-field">
          <label for="slug">Slug <span class="req">*</span></label>
          <input id="slug" name="slug" type="text" required
                 placeholder="p.sh. elektricist"
                 pattern="[a-z0-9\-]+"
                 value="<?= e((string)($_POST['slug'] ?? '')) ?>">
          <small>Vetëm shkronja të vogla, numra dhe viza.</small>
        </div>

        <div class="admin-field">
          <label for="name_sq">Emri (Shqip) <span class="req">*</span></label>
          <input id="name_sq" name="name_sq" type="text" required
                 placeholder="p.sh. Elektricist"
                 value="<?= e((string)($_POST['name_sq'] ?? '')) ?>">
        </div>

        <div class="admin-field">
          <label for="name_sr">Emri (Serbisht) <span class="req">*</span></label>
          <input id="name_sr" name="name_sr" type="text" required
                 placeholder="p.sh. Električar"
                 value="<?= e((string)($_POST['name_sr'] ?? '')) ?>">
        </div>

        <div class="admin-field">
          <label for="emoji">Emoji</label>
          <input id="emoji" name="emoji" type="text" maxlength="10"
                 placeholder="p.sh. ⚡"
                 value="<?= e((string)($_POST['emoji'] ?? '')) ?>">
        </div>

        <div class="admin-field">
          <label for="icon">Ikona (Lucide)</label>
          <input id="icon" name="icon" type="text"
                 placeholder="p.sh. zap"
                 value="<?= e((string)($_POST['icon'] ?? '')) ?>">
        </div>

        <div class="admin-field">
          <label for="sort_order">Renditja</label>
          <input id="sort_order" name="sort_order" type="number" value="<?= (int)($_POST['sort_order'] ?? 0) ?>" min="0">
        </div>

        <div class="admin-form-actions">
          <button type="submit" class="admin-btn admin-btn-primary">
            ➕ Shto kategorinë
          </button>
        </div>
      </form>
    </section>

    <!-- TABELA -->
    <section class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">📋 Lista e kategorive</h2>
        <div class="admin-table-controls">
          <div class="admin-search">
            <span>🔍</span>
            <input type="text" id="catSearch" placeholder="Kërko slug, emër ose emoji...">
          </div>
          <select id="catFilter" class="admin-filter-select">
            <option value="all">Të gjitha</option>
            <option value="active">Vetëm aktive</option>
            <option value="inactive">Vetëm joaktive</option>
            <option value="used">Në përdorim</option>
          </select>
        </div>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table" id="catTable">
          <thead>
            <tr>
              <th>ID</th>
              <th>Kategoria</th>
              <th>Slug</th>
              <th>Shqip</th>
              <th>Serbisht</th>
              <th>Renditja</th>
              <th>Përdorimet</th>
              <th>Statusi</th>
              <th class="text-right">Veprime</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr data-active="<?= (int)$cat['is_active'] ?>"
                  data-usage="<?= (int)$cat['usage_count'] ?>"
                  data-search="<?= e(mb_strtolower($cat['slug'] . ' ' . $cat['name_sq'] . ' ' . $cat['name_sr'] . ' ' . ($cat['emoji'] ?? ''))) ?>">
                <td><span class="admin-id-chip">#<?= (int)$cat['id'] ?></span></td>
                <td>
                  <div class="admin-cat-cell">
                    <?php $categoryEmoji = trim((string)($cat['emoji'] ?? '')) ?: ($categoryIconFallbacks[$cat['icon'] ?? ''] ?? '🛠️'); ?>
                    <span class="admin-cat-emoji" role="img" aria-label="<?= e($cat['name_sq']) ?>" title="<?= e($cat['name_sq']) ?>"><?= e($categoryEmoji) ?></span>
                    <div>
                      <strong class="admin-cat-name"><?= e($cat['name_sq']) ?></strong>
                      <small class="admin-cat-icon"><?= e($cat['icon'] ?: '—') ?></small>
                    </div>
                  </div>
                </td>
                <td><code class="admin-code"><?= e($cat['slug']) ?></code></td>
                <td><?= e($cat['name_sq']) ?></td>
                <td class="admin-muted-text"><?= e($cat['name_sr']) ?></td>
                <td><span class="admin-sort-chip"><?= (int)$cat['sort_order'] ?></span></td>
                <td>
                  <span class="admin-badge <?= (int)$cat['usage_count'] > 0 ? 'admin-badge-info' : 'admin-badge-muted' ?>">
                    <?= (int)$cat['usage_count'] ?> mjeshtër
                  </span>
                </td>
                <td>
                  <?php if ((int)$cat['is_active'] === 1): ?>
                    <span class="admin-badge admin-badge-success">● Aktive</span>
                  <?php else: ?>
                    <span class="admin-badge admin-badge-muted">○ Joaktive</span>
                  <?php endif; ?>
                </td>
                <td class="admin-actions-cell text-right">
                  <form method="post" style="display:inline">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                    <button type="submit" class="admin-icon-btn <?= (int)$cat['is_active'] === 1 ? 'admin-icon-warn' : 'admin-icon-success' ?>"
                            title="<?= (int)$cat['is_active'] === 1 ? 'Çaktivizo' : 'Aktivizo' ?>">
                      <?= (int)$cat['is_active'] === 1 ? '⏸️' : '▶️' ?>
                    </button>
                  </form>

                  <button type="button"
                          class="admin-icon-btn admin-icon-danger btn-delete-cat"
                          data-id="<?= (int)$cat['id'] ?>"
                          data-name="<?= e($cat['name_sq']) ?>"
                          data-usage="<?= (int)$cat['usage_count'] ?>"
                          title="Fshi">
                    🗑️
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div class="admin-empty" id="emptySearch" hidden>
          <div class="admin-empty-icon">🔎</div>
          <h3>Asnjë kategori nuk u gjet</h3>
          <p>Provo një fjalë tjetër ose hiq filtrat.</p>
        </div>
      </div>
    </section>
    <?php require __DIR__ . '/layout_footer.php'; ?>
  </main>
</div>

<!-- MODAL KONFIRMIMI FSHIRJES -->
<div class="admin-modal" id="deleteModal" aria-hidden="true">
  <div class="admin-modal-backdrop" data-close></div>
  <div class="admin-modal-content" role="dialog" aria-modal="true">
    <div class="admin-modal-icon">🗑️</div>
    <h3>Fshi kategorinë?</h3>
    <p id="deleteModalText">A jeni i sigurt që dëshironi ta fshini këtë kategori?</p>
    <div class="admin-modal-actions">
      <button type="button" class="admin-btn admin-btn-ghost" data-close>Anulo</button>
      <a href="#" class="admin-btn admin-btn-danger" id="confirmDeleteBtn">🗑️ Po, fshi</a>
    </div>
  </div>
</div>

<!-- TOAST -->
<div id="adminToastContainer"></div>

<script>
// ===== THEME =====
(function () {
  var toggle = document.getElementById('adminThemeToggle');
  // Theme handled externally by theme.js, no-op here.
})();

// ===== TOGGLE FORMA SHTIMI =====
(function () {
  var card = document.getElementById('addCategoryCard');
  var openBtn = document.getElementById('toggleAddForm');
  var closeBtn = document.getElementById('closeAddForm');

  openBtn.addEventListener('click', function () {
    card.classList.add('show');
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    var firstInput = card.querySelector('input');
    if (firstInput) setTimeout(() => firstInput.focus(), 300);
  });

  closeBtn.addEventListener('click', function () {
    card.classList.remove('show');
  });
})();

// ===== KËRKIM + FILTRIM =====
(function () {
  var searchInput = document.getElementById('catSearch');
  var filterSelect = document.getElementById('catFilter');
  var rows = document.querySelectorAll('#catTable tbody tr');
  var emptyState = document.getElementById('emptySearch');

  function applyFilters() {
    var q = (searchInput.value || '').toLowerCase().trim();
    var f = filterSelect.value;
    var visible = 0;

    rows.forEach(function (row) {
      var search = row.dataset.search || '';
      var active = row.dataset.active === '1';
      var usage = parseInt(row.dataset.usage || '0', 10);

      var matchQ = !q || search.includes(q);
      var matchF = true;
      if (f === 'active') matchF = active;
      else if (f === 'inactive') matchF = !active;
      else if (f === 'used') matchF = usage > 0;

      var show = matchQ && matchF;
      row.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    emptyState.hidden = visible > 0;
  }

  searchInput.addEventListener('input', applyFilters);
  filterSelect.addEventListener('change', applyFilters);
})();

// ===== MODAL KONFIRMIMI FSHIRJES =====
(function () {
  var modal = document.getElementById('deleteModal');
  var modalText = document.getElementById('deleteModalText');
  var confirmBtn = document.getElementById('confirmDeleteBtn');

  document.querySelectorAll('.btn-delete-cat').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.dataset.id;
      var name = btn.dataset.name;
      var usage = parseInt(btn.dataset.usage || '0', 10);

      if (usage > 0) {
        showToast('⚠️ Kategoria "«' + name + '»" përdoret nga ' + usage + ' mjeshtër!');
        return;
      }

      modalText.textContent = 'A jeni i sigurt që dëshironi ta fshini kategorinë "«' + name + '»"? Ky veprim nuk mund të kthehet.';
      confirmBtn.href = '#';
      confirmBtn.onclick = function (e) {
        e.preventDefault();
        var form = document.createElement('form');
        form.method = 'post';
        [['action', 'delete'], ['id', id], ['csrf_token', document.querySelector('meta[name="csrf-token"]').content]].forEach(function (pair) {
          var input = document.createElement('input');
          input.type = 'hidden';
          input.name = pair[0];
          input.value = pair[1];
          form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
      };
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
    });
  });

  modal.querySelectorAll('[data-close]').forEach(function (el) {
    el.addEventListener('click', function () {
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal.classList.contains('open')) {
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
    }
  });
})();

// ===== TOAST =====
function showToast(message) {
  var container = document.getElementById('adminToastContainer');
  if (!container) return;
  var toast = document.createElement('div');
  toast.className = 'admin-toast';
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(function () { toast.classList.add('show'); }, 30);
  setTimeout(function () {
    toast.classList.remove('show');
    setTimeout(function () { toast.remove(); }, 400);
  }, 3500);
}

// ===== AUTO-SHOW TOAST PËR SUKSES =====
<?php if ($success !== ''): ?>
document.addEventListener('DOMContentLoaded', function () {
  showToast('✅ <?= e($success) ?>');
});
<?php endif; ?>
</script>
<script src="../assets/js/theme.js?v=3"></script>
<script src="nav.js?v=1"></script>
</body>
</html>
