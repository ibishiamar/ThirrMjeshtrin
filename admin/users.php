<?php
require __DIR__ . '/../config.php';
$admin = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $id = (int)($_POST['delete_id'] ?? 0);
    if ($id > 0 && $id !== (int)$admin['id']) {
        $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $roleStmt->execute([$id]);
        $targetRole = $roleStmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM artisan_profiles WHERE user_id = ?");
        $stmt->execute([$id]);
        if ($targetRole === 'admin') {
            $_SESSION['admin_error'] = 'Llogarite admin nuk mund te fshihen ketu.';
        } elseif ((int)$stmt->fetchColumn() > 0) {
            $_SESSION['admin_error'] = 'Fshini publikimet e ketij perdoruesi para fshirjes.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM reviews WHERE user_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM artisan_requests WHERE user_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                $pdo->commit();
                $_SESSION['admin_success'] = 'Perdoruesi u fshi.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $_SESSION['admin_error'] = 'Perdoruesi nuk mund te fshihet sepse ka te dhena te lidhura.';
            }
        }
    }
    header('Location: users.php');
    exit;
}


$users = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM artisan_profiles a WHERE a.user_id = u.id) AS listings_count
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

$total    = count($users);
$admins   = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$artisans = count(array_filter($users, fn($u) => $u['role'] === 'artisan'));
$clients  = $total - $admins - $artisans;

$success = $_SESSION['admin_success'] ?? '';
$error = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

$pageTitle   = 'Përdoruesit';
$pageEyebrow = 'Menaxhim';
$pageHeading = '👥 Përdoruesit';
$pageSub     = 'Shiko, filtro dhe menaxho të gjithë llogaritë e regjistruara.';
$activeNav   = 'users';

ob_start();
?>
<div class="admin-search">
  <span>🔍</span>
  <input type="text" id="adminSearch" placeholder="Kërko emër, email ose rol...">
</div>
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

<section class="admin-stats-grid">
  <div class="admin-stat-card">
    <div class="admin-stat-icon">👥</div>
    <div><span class="admin-stat-label">Gjithsej</span><strong class="admin-stat-value"><?= $total ?></strong></div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">🔧</div>
    <div><span class="admin-stat-label">Mjeshtër</span><strong class="admin-stat-value"><?= $artisans ?></strong></div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">🙋</div>
    <div><span class="admin-stat-label">Klientë</span><strong class="admin-stat-value"><?= $clients ?></strong></div>
  </div>
  <div class="admin-stat-card admin-stat-warn">
    <div class="admin-stat-icon">🛡️</div>
    <div><span class="admin-stat-label">Adminë</span><strong class="admin-stat-value"><?= $admins ?></strong></div>
  </div>
</section>

<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📋 Lista e përdoruesve</h2>
    <select id="adminFilter" class="admin-filter-select">
      <option value="all">Të gjitha rolet</option>
      <option value="admin">Adminë</option>
      <option value="artisan">Mjeshtër</option>
      <option value="client">Klientë</option>
    </select>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table" data-filterable>
      <thead>
        <tr>
          <th>ID</th>
          <th>Përdoruesi</th>
          <th>Email</th>
          <th>Roli</th>
          <th>Statusi</th>
          <th>Publikime</th>
          <th>Regjistruar</th>
          <th class="text-right">Veprime</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr data-status="<?= e($u['role']) ?>">
            <td data-label="ID"><span class="admin-id-chip">#<?= (int)$u['id'] ?></span></td>
            <td data-label="Përdoruesi">
              <div class="admin-user-cell">
                <div class="admin-avatar-cell">
                  <?= e(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) ?>
                </div>
                <div>
                  <strong class="admin-user-name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong>
                  <small class="admin-user-email"><?= e($u['company_name'] ?: '—') ?></small>
                </div>
              </div>
            </td>
            <td data-label="Email"><?= e($u['email']) ?></td>
            <td data-label="Roli">
              <?php
                $roleClass = match($u['role']) {
                    'admin'   => 'admin-badge-warn',
                    'artisan' => 'admin-badge-info',
                    default   => 'admin-badge-muted',
                };
                $roleLabel = match($u['role']) {
                    'admin'   => '🛡️ Admin',
                    'artisan' => '🔧 Mjeshtër',
                    default   => '🙋 Klient',
                };
              ?>
              <span class="admin-badge <?= $roleClass ?>"><?= $roleLabel ?></span>
            </td>
            <td data-label="Statusi">
              <?php if ($u['status'] === 'active'): ?>
                <span class="admin-badge admin-badge-success">● Aktiv</span>
              <?php elseif ($u['status'] === 'pending'): ?>
                <span class="admin-badge admin-badge-warn">● Në pritje</span>
              <?php else: ?>
                <span class="admin-badge admin-badge-danger">● Pezulluar</span>
              <?php endif; ?>
            </td>
            <td data-label="Publikime"><span class="admin-sort-chip"><?= (int)$u['listings_count'] ?></span></td>
            <td data-label="Regjistruar" class="admin-muted-text"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td data-label="Veprime" class="admin-actions-cell text-right">
              <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                <button type="button" class="admin-icon-btn admin-icon-danger btn-delete"
                        data-id="<?= (int)$u['id'] ?>"
                        data-name="<?= e($u['first_name'] . ' ' . $u['last_name']) ?>"
                        data-usage="<?= (int)$u['listings_count'] ?>"
                        data-csrf="<?= e(csrfToken()) ?>"
                        title="Fshi">🗑️</button>
              <?php else: ?>
                <span class="admin-badge admin-badge-info">Ti</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="admin-empty" id="adminEmpty" hidden>
      <div class="admin-empty-icon">🔎</div>
      <h3>Asnjë përdorues nuk u gjet</h3>
      <p>Provo një fjalë tjetër.</p>
    </div>
  </div>
</section>

<script>
document.querySelectorAll('.btn-delete').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var name = btn.dataset.name;
    var usage = parseInt(btn.dataset.usage || '0', 10);
    if (usage > 0) {
      showAdminToast('⚠️ ' + name + ' ka ' + usage + ' publikime! Fshij ato së pari.');
      return;
    }
    var form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML = '<input type="hidden" name="delete_id" value="' + btn.dataset.id + '">' +
      '<input type="hidden" name="csrf_token" value="' + btn.dataset.csrf + '">';
    document.body.appendChild(form);
    openAdminModal({
      title: 'Fshi përdoruesin?',
      text: 'A jeni i sigurt që dëshironi të fshini "' + name + '"? Ky veprim nuk mund të kthehet.',
      icon: '👤',
      href: '#',
      confirmText: '🗑️ Po, fshi'
    });
    var confirmBtn = document.getElementById('modalConfirmBtn');
    confirmBtn.onclick = function (e) { e.preventDefault(); form.submit(); };
  });
});
</script>

<?php require __DIR__ . '/layout_bottom.php'; ?>
