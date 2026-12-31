<?php
require __DIR__ . '/../config.php';
$admin = requireAdmin();

// ============ TRAJTO POST: Fshi vlerësim ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $rid = (int)($_POST['review_id'] ?? 0);
    $backFilter = $_POST['redirect_filter'] ?? '';

    if ($rid) {
        try {
            $stmt = $pdo->prepare("SELECT artisan_id FROM reviews WHERE id = ? LIMIT 1");
            $stmt->execute([$rid]);
            $artisanId = (int)$stmt->fetchColumn();
            if ($artisanId > 0) {
                $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$rid]);
                $pdo->prepare("UPDATE artisan_profiles SET rating_avg = (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE artisan_id = ?), rating_count = (SELECT COUNT(*) FROM reviews WHERE artisan_id = ?) WHERE id = ?")
                    ->execute([$artisanId, $artisanId, $artisanId]);
                $_SESSION['admin_success'] = "Vler\u{00eb}simi u fshi.";
            } else {
                $_SESSION['admin_error'] = 'Vleresimi nuk u gjet.';
            }
        } catch (Throwable $e) {
            $_SESSION['admin_error'] = "Nuk mund t\u{00eb} fshihet vler\u{00eb}simi. Provo p\u{00eb}rs\u{00eb}ri.";
        }
    }

    header('Location: reviews.php' . ($backFilter !== '' && $backFilter !== 'all' ? '?filter=' . urlencode($backFilter) : ''));
    exit;
}

// ============ FILTRAT & KËRKIMI ============
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', '5', '4', '3', 'low'], true)) {
    $filter = 'all';
}
$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT r.*, u.first_name, u.last_name, u.email,
               a.title, a.profession_title, a.photo
        FROM reviews r
        JOIN users u ON u.id = r.user_id
        JOIN artisan_profiles a ON a.id = r.artisan_id";

$where = [];
$params = [];

if ($filter === '5') {
    $where[] = "r.rating = 5";
} elseif ($filter === '4') {
    $where[] = "r.rating = 4";
} elseif ($filter === '3') {
    $where[] = "r.rating = 3";
} elseif ($filter === 'low') {
    $where[] = "r.rating <= 2";
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ?
                 OR a.title LIKE ? OR a.profession_title LIKE ? OR r.comment LIKE ?)";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

// ============ STATISTIKAT ============
$totalReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avgRating    = (float)$pdo->query("SELECT COALESCE(AVG(rating), 0) FROM reviews")->fetchColumn();
$fiveStar     = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 5")->fetchColumn();
$lowStar      = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE rating <= 2")->fetchColumn();

// ============ MESAZHET FLASH ============
$success = $_SESSION['admin_success'] ?? '';
$error   = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

// ============ VARIABLAT E LAYOUT-IT ============
$pageTitle   = 'Vlerësimet';
$pageEyebrow = 'Menaxhim';
$pageHeading = '⭐ Vlerësimet';
$pageSub     = 'Shiko, filtro dhe menaxho vlerësimet e klientëve për mjeshtrit.';
$activeNav   = 'reviews';

// Header action: forma e kërkimit
ob_start();
?>
<form method="get" class="admin-search" style="padding:6px 14px;">
  <?php if ($filter !== 'all'): ?>
    <input type="hidden" name="filter" value="<?= e($filter) ?>">
  <?php endif; ?>
  <span>🔍</span>
  <input type="text" name="q" value="<?= e($search) ?>" placeholder="Kërko klient, mjeshtër ose koment...">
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
    <div class="admin-stat-icon">⭐</div>
    <div>
      <span class="admin-stat-label">Gjithsej</span>
      <strong class="admin-stat-value"><?= $totalReviews ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">📊</div>
    <div>
      <span class="admin-stat-label">Mesatarja</span>
      <strong class="admin-stat-value"><?= number_format($avgRating, 2) ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">🌟</div>
    <div>
      <span class="admin-stat-label">5 Yje</span>
      <strong class="admin-stat-value"><?= $fiveStar ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-warn">
    <div class="admin-stat-icon">⚠️</div>
    <div>
      <span class="admin-stat-label">1–2 Yje</span>
      <strong class="admin-stat-value"><?= $lowStar ?></strong>
    </div>
  </div>
</section>

<!-- FILTRAT + LISTA -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📋 Lista e vlerësimeve</h2>
    <div class="admin-filters" style="margin-bottom:0">
      <a href="?filter=all<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === 'all' ? 'is-active' : '' ?>">📋 Të gjitha</a>
      <a href="?filter=5<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === '5' ? 'is-active' : '' ?>">🌟 5★</a>
      <a href="?filter=4<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === '4' ? 'is-active' : '' ?>">⭐ 4★</a>
      <a href="?filter=3<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === '3' ? 'is-active' : '' ?>">✨ 3★</a>
      <a href="?filter=low<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
         class="<?= $filter === 'low' ? 'is-active' : '' ?>">⚠️ 1–2★</a>
    </div>
  </div>

  <?php if ($search !== ''): ?>
    <div class="admin-alert admin-alert-info" style="margin-bottom:16px">
      <span>🔍</span>
      Rezultate për <strong>"<?= e($search) ?>"</strong> — <?= count($reviews) ?> vlerësime
      <a href="reviews.php<?= $filter !== 'all' ? '?filter=' . e($filter) : '' ?>"
         class="admin-btn admin-btn-sm admin-btn-ghost" style="margin-left:auto">✕ Pastro</a>
    </div>
  <?php endif; ?>

  <?php if (empty($reviews)): ?>
    <div class="admin-empty">
      <div class="admin-empty-icon">⭐</div>
      <h3>Nuk u gjet asnjë vlerësim</h3>
      <p><?= $search !== '' ? 'Provo një fjalë tjetër ose pastro kërkimin.' : 'Nuk ka vlerësime në këtë filtër.' ?></p>
    </div>
  <?php else: ?>
    <div class="admin-requests">
      <?php foreach ($reviews as $r): ?>
        <div class="request-card review-card">
          <div class="request-head">
            <div class="review-head-left">
              <div class="admin-avatar-cell">
                <?= e(mb_strtoupper(mb_substr($r['first_name'], 0, 1) . mb_substr($r['last_name'], 0, 1))) ?>
              </div>
              <div>
                <strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong>
                <div class="user-sub">📧 <?= e($r['email']) ?></div>
              </div>
            </div>
            <small class="admin-muted-text"><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></small>
          </div>

          <div class="review-body">
            <div class="review-artisan">
              <span class="admin-muted-text">për</span>
              <strong><?= e($r['title'] ?: $r['profession_title']) ?></strong>
            </div>
            <div class="review-stars">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <span class="<?= $i <= (int)$r['rating'] ? 'star-on' : 'star-off' ?>">★</span>
              <?php endfor; ?>
              <span class="review-rating-num"><?= (int)$r['rating'] ?>/5</span>
            </div>
            <?php if (!empty($r['comment'])): ?>
              <div class="review-comment"><?= nl2br(e($r['comment'])) ?></div>
            <?php endif; ?>
          </div>

          <form method="post" class="request-actions">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="redirect_filter" value="<?= e($filter) ?>">
            <button type="button"
                    class="admin-btn admin-btn-danger btn-delete-review"
                    data-id="<?= (int)$r['id'] ?>"
                    data-name="<?= e($r['first_name'] . ' ' . $r['last_name']) ?>"
                    data-filter="<?= e($filter) ?>">
              🗑️ Fshij vlerësimin
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<script>
// Modal konfirmimi për fshirje (POST)
document.querySelectorAll('.btn-delete-review').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = btn.dataset.id;
    var name = btn.dataset.name;
    var filter = btn.dataset.filter;

    // Krijojmë formë të fshehur
    var form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML =
      '<input type="hidden" name="review_id" value="' + id + '">' +
      '<input type="hidden" name="redirect_filter" value="' + filter + '">' +
      '<input type="hidden" name="csrf_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
    document.body.appendChild(form);

    openAdminModal({
      title: 'Fshi vlerësimin?',
      text: 'A jeni i sigurt që dëshironi të fshini vlerësimin e "' + name + '"? Ky veprim nuk mund të kthehet.',
      icon: '⭐',
      href: '#',
      confirmText: '🗑️ Po, fshi'
    });

    var confirmBtn = document.getElementById('modalConfirmBtn');
    confirmBtn.onclick = function (e) {
      e.preventDefault();
      form.submit();
    };
  });
});
</script>

<?php require __DIR__ . '/layout_bottom.php'; ?>
