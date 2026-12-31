<?php
require __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/listing_delete.php';
$admin = requireAdmin();

// ============ TRAJTO POST: Fsheh / Publiko / Fshi ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $lid    = (int)($_POST['listing_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($lid) {
        try {
            if ($action === 'hide') {
                $pdo->prepare("UPDATE artisan_profiles SET is_available = 0 WHERE id = ?")->execute([$lid]);
                $_SESSION['admin_success'] = '🙈 Shpallja u fsheh.';
            } elseif ($action === 'show') {
                $pdo->prepare("UPDATE artisan_profiles SET is_available = 1 WHERE id = ?")->execute([$lid]);
                $_SESSION['admin_success'] = '👁️ Shpallja u publikua.';
            } elseif ($action === 'delete') {
                deleteArtisanListing($pdo, $lid);
                $_SESSION['admin_success'] = '🗑️ Shpallja u fshi.';
            }
        } catch (Throwable $e) {
            $_SESSION['admin_error'] = '❌ Gabim: ' . $e->getMessage();
        }
    }

    $back = $_POST['redirect_filter'] ?? '';
    header('Location: listings.php' . ($back !== '' && $back !== 'all' ? '?filter=' . urlencode($back) : ''));
    exit;
}

// ============ FILTRAT & KËRKIMI ============
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'active', 'hidden'], true)) {
    $filter = 'all';
}
$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT a.*, u.first_name, u.last_name,
               c.name_sq AS category_name, ci.name_sq AS city_name,
               (SELECT COUNT(*) FROM listing_images WHERE listing_id = a.id) AS photo_count
        FROM artisan_profiles a
        JOIN users u ON u.id = a.user_id
        LEFT JOIN categories c ON c.id = a.category_id
        LEFT JOIN cities ci ON ci.id = a.city_id";

$where = [];
$params = [];

if ($filter === 'active') {
    $where[] = "a.is_available = 1";
} elseif ($filter === 'hidden') {
    $where[] = "a.is_available = 0";
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(a.title LIKE ? OR a.profession_title LIKE ? OR a.company_name LIKE ?
                 OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?
                 OR c.name_sq LIKE ? OR ci.name_sq LIKE ?)";
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

// ============ STATISTIKAT ============
$totalListings  = (int)$pdo->query("SELECT COUNT(*) FROM artisan_profiles")->fetchColumn();
$activeListings = (int)$pdo->query("SELECT COUNT(*) FROM artisan_profiles WHERE is_available = 1")->fetchColumn();
$hiddenListings = (int)$pdo->query("SELECT COUNT(*) FROM artisan_profiles WHERE is_available = 0")->fetchColumn();
$withPhotos     = (int)$pdo->query("SELECT COUNT(DISTINCT listing_id) FROM listing_images")->fetchColumn();

// ============ MESAZHET FLASH ============
$success = $_SESSION['admin_success'] ?? '';
$error   = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

// ============ VARIABLAT E LAYOUT-IT ============
$pageTitle   = 'Shpalljet';
$pageEyebrow = 'Menaxhim';
$pageHeading = '📋 Shpalljet';
$pageSub     = 'Shiko, fshih, publiko ose fshi shpalljet e mjeshtërve.';
$activeNav   = 'listings';

// Header actions (formë kërkimi në header)
ob_start();
?>
<form method="get" class="admin-search" style="padding:6px 14px;">
  <?php if ($filter !== 'all'): ?>
    <input type="hidden" name="filter" value="<?= e($filter) ?>">
  <?php endif; ?>
  <span>🔍</span>
  <input type="text" name="q" value="<?= e($search) ?>" placeholder="Kërko titull, mjeshtër, kategori ose qytet...">
</form>
<?php
$headerActions = ob_get_clean();

require __DIR__ . '/layout_top.php';
?>

<?php if ($success !== ''): ?>
  <div class="admin-alert admin-alert-success"><span>✅</span> <?= e($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="admin-alert admin-alert-error"><span>⚠️</span> <?= e($error) ?></div>
<?php endif; ?>

<!-- STATS -->
<section class="admin-stats-grid">
  <div class="admin-stat-card">
    <div class="admin-stat-icon">📋</div>
    <div>
      <span class="admin-stat-label">Gjithsej</span>
      <strong class="admin-stat-value"><?= $totalListings ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">✅</div>
    <div>
      <span class="admin-stat-label">Aktive</span>
      <strong class="admin-stat-value"><?= $activeListings ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-muted">
    <div class="admin-stat-icon">🙈</div>
    <div>
      <span class="admin-stat-label">Fshehura</span>
      <strong class="admin-stat-value"><?= $hiddenListings ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">📸</div>
    <div>
      <span class="admin-stat-label">Me foto</span>
      <strong class="admin-stat-value"><?= $withPhotos ?></strong>
    </div>
  </div>
</section>

<!-- FILTRAT -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📋 Lista e shpalljeve</h2>
    <div class="admin-filters" style="margin-bottom:0">
      <a href="?filter=all<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === 'all' ? 'is-active' : '' ?>">📋 Të gjitha</a>
      <a href="?filter=active<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === 'active' ? 'is-active' : '' ?>">✅ Aktive</a>
      <a href="?filter=hidden<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === 'hidden' ? 'is-active' : '' ?>">🙈 Fshehura</a>
    </div>
  </div>

  <?php if ($search !== ''): ?>
    <div class="admin-alert admin-alert-info" style="margin-bottom:16px">
      <span>🔍</span>
      Rezultate për <strong>"<?= e($search) ?>"</strong> — <?= count($listings) ?> shpallje
      <a href="listings.php<?= $filter !== 'all' ? '?filter=' . e($filter) : '' ?>"
         class="admin-btn admin-btn-sm admin-btn-ghost" style="margin-left:auto">✕ Pastro</a>
    </div>
  <?php endif; ?>

  <?php if (empty($listings)): ?>
    <div class="admin-empty">
      <div class="admin-empty-icon">📭</div>
      <h3>Nuk u gjet asnjë shpallje</h3>
      <p><?= $search !== '' ? 'Provo një fjalë tjetër ose pastro kërkimin.' : 'Nuk ka shpallje në këtë filtër.' ?></p>
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Shpallja</th>
            <th>Mjeshtri</th>
            <th>Kategoria / Qyteti</th>
            <th>Foto</th>
            <th>Statusi</th>
            <th class="text-right">Veprime</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($listings as $l): ?>
            <tr>
              <td data-label="ID"><span class="admin-id-chip">#<?= (int)$l['id'] ?></span></td>
              <td data-label="Shpallja">
                <div class="admin-listing-cell">
                  <?php if (!empty($l['photo'])): ?>
                    <img src="../uploads/<?= e($l['photo']) ?>" alt="" class="listing-thumb">
                  <?php else: ?>
                    <div class="listing-thumb listing-thumb-empty">🔧</div>
                  <?php endif; ?>
                  <div>
                    <a href="../post.php?id=<?= (int)$l['id'] ?>" target="_blank" class="listing-title">
                      <?= e($l['title'] ?: $l['profession_title']) ?>
                    </a>
                    <?php if (!empty($l['company_name'])): ?>
                      <div class="user-sub">🏢 <?= e($l['company_name']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td data-label="Mjeshtri">
                <div class="admin-user-cell">
                  <div class="admin-avatar-cell">
                    <?= e(mb_strtoupper(mb_substr($l['first_name'], 0, 1) . mb_substr($l['last_name'], 0, 1))) ?>
                  </div>
                  <div>
                    <strong class="admin-user-name"><?= e($l['first_name'] . ' ' . $l['last_name']) ?></strong>
                  </div>
                </div>
              </td>
              <td data-label="Kategoria / Qyteti">
                <div>🛠️ <?= e($l['category_name'] ?? '—') ?></div>
                <div class="user-sub">📍 <?= e($l['city_name'] ?? '—') ?></div>
              </td>
              <td data-label="Foto">
                <?php if ((int)$l['photo_count'] > 0): ?>
                  <span class="photo-count">📸 <?= (int)$l['photo_count'] ?></span>
                <?php else: ?>
                  <span class="admin-muted-text">—</span>
                <?php endif; ?>
              </td>
              <td data-label="Statusi">
                <?php if ((int)$l['is_available']): ?>
                  <span class="admin-badge admin-badge-success">● Aktiv</span>
                <?php else: ?>
                  <span class="admin-badge admin-badge-danger">○ Fshehur</span>
                <?php endif; ?>
              </td>
              <td data-label="Veprime" class="admin-actions-cell text-right">
                <form method="post" class="inline-form">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="listing_id" value="<?= (int)$l['id'] ?>">
                  <input type="hidden" name="redirect_filter" value="<?= e($filter) ?>">

                  <?php if ((int)$l['is_available']): ?>
                    <button type="submit" name="action" value="hide"
                            class="admin-icon-btn admin-icon-warn" title="Fsheh shpalljen">🙈</button>
                  <?php else: ?>
                    <button type="submit" name="action" value="show"
                            class="admin-icon-btn admin-icon-success" title="Publiko shpalljen">👁️</button>
                  <?php endif; ?>

                  <button type="button"
                          class="admin-icon-btn admin-icon-danger btn-delete-listing"
                          data-id="<?= (int)$l['id'] ?>"
                          data-title="<?= e($l['title'] ?: $l['profession_title']) ?>"
                          data-filter="<?= e($filter) ?>"
                          title="Fshi">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<script>
// Modal konfirmimi për fshirje
document.querySelectorAll('.btn-delete-listing').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = btn.dataset.id;
    var title = btn.dataset.title;
    var filter = btn.dataset.filter;

    // Krijojmë një formë të fshehur për të dërguar POST me action=delete
    var form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML =
      '<input type="hidden" name="listing_id" value="' + id + '">' +
      '<input type="hidden" name="action" value="delete">' +
      '<input type="hidden" name="redirect_filter" value="' + filter + '">' +
      '<input type="hidden" name="csrf_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
    document.body.appendChild(form);

    // Modal-i universal e pranon href, prandaj përdorim callback
    openAdminModal({
      title: 'Fshi shpalljen?',
      text: 'A jeni i sigurt që dëshironi të fshini "' + title + '"? Ky veprim nuk mund të kthehet.',
      icon: '📋',
      href: '#',
      confirmText: '🗑️ Po, fshi'
    });

    // Ndryshojmë sjelljen e butonit të konfirmimit që të submitojë formën
    var confirmBtn = document.getElementById('modalConfirmBtn');
    confirmBtn.onclick = function (e) {
      e.preventDefault();
      form.submit();
    };
  });
});
</script>

<?php require __DIR__ . '/layout_bottom.php'; ?>
