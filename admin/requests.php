<?php
require __DIR__ . '/../config.php';
$admin = requireAdmin();

// ============ TRAJTO POST: Aprovo / Refuzo ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $reqId  = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $targetStatus = $_POST['redirect_status'] ?? ($_GET['status'] ?? 'pending');

    if ($reqId && in_array($action, ['approve', 'reject'], true)) {
        $stmt = $pdo->prepare("SELECT * FROM artisan_requests WHERE id = ?");
        $stmt->execute([$reqId]);
        $req = $stmt->fetch();

        if (!$req) {
            $_SESSION['admin_error'] = '❌ Kërkesa nuk u gjet.';
            header('Location: requests.php?status=' . urlencode($targetStatus));
            exit;
        }

        if ($req['status'] !== 'pending') {
            $_SESSION['admin_error'] = '⚠️ Kjo kërkesë është përpunuar më parë.';
            header('Location: requests.php?status=' . urlencode($targetStatus));
            exit;
        }

        try {
            $pdo->beginTransaction();

            if ($action === 'approve') {
                $pdo->prepare("
                    UPDATE users
                    SET role = 'artisan', is_verified = 1, verified_at = NOW(),
                        company_name = ?, company_id = ?, status = 'active'
                    WHERE id = ?
                ")->execute([$req['company_name'], $req['company_id'], $req['user_id']]);

                $exists = $pdo->prepare("SELECT id FROM artisan_profiles WHERE user_id = ? LIMIT 1");
                $exists->execute([$req['user_id']]);
                $profileId = $exists->fetchColumn();

                if (!$profileId) {
                    $ustmt = $pdo->prepare("SELECT phone FROM users WHERE id = ?");
                    $ustmt->execute([$req['user_id']]);
                    $u = $ustmt->fetch();

                    $slug = 'mjeshtri-' . $req['user_id'] . '-' . time() . '-' . bin2hex(random_bytes(3));
                    $profession = $req['company_name'] ?: 'Mjeshtër';

                    $pdo->prepare("
                        INSERT INTO artisan_profiles
                            (user_id, slug, profession_title, title, company_name, description, phone,
                             city_id, category_id, is_available, is_verified, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, NOW())
                    ")->execute([
                        $req['user_id'], $slug, $profession, $profession,
                        $req['company_name'], $req['message'],
                        $req['phone'] ?: ($u['phone'] ?? ''),
                        $req['city_id'], $req['category_id']
                    ]);
                }

                $pdo->prepare("
                    UPDATE artisan_requests
                    SET status = 'approved', reviewed_at = NOW(), reviewed_by = ?
                    WHERE id = ?
                ")->execute([$admin['id'], $reqId]);

                $pdo->commit();
                $_SESSION['admin_success'] = '✅ Kërkesa u aprovua. Përdoruesi tani është mjeshtër i verifikuar.';
            } else {
                $pdo->prepare("
                    UPDATE artisan_requests
                    SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?
                    WHERE id = ?
                ")->execute([$admin['id'], $reqId]);
                $pdo->commit();
                $_SESSION['admin_success'] = '❌ Kërkesa u refuzua.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['admin_error'] = 'Gabim: ' . $e->getMessage();
        }

        header('Location: requests.php?status=' . urlencode($targetStatus));
        exit;
    }
}

// ============ FILTRAT ============
$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$sql = "SELECT r.*, u.first_name, u.last_name, u.email, u.phone AS user_phone,
               c.name_sq AS city_name, cat.name_sq AS category_name
        FROM artisan_requests r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN cities c ON c.id = r.city_id
        LEFT JOIN categories cat ON cat.id = r.category_id";
$params = [];
if ($filter !== 'all') {
    $sql .= " WHERE r.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// ============ STATISTIKAT ============
$pendingCount  = (int)$pdo->query("SELECT COUNT(*) FROM artisan_requests WHERE status = 'pending'")->fetchColumn();
$approvedCount = (int)$pdo->query("SELECT COUNT(*) FROM artisan_requests WHERE status = 'approved'")->fetchColumn();
$rejectedCount = (int)$pdo->query("SELECT COUNT(*) FROM artisan_requests WHERE status = 'rejected'")->fetchColumn();
$totalCount    = $pendingCount + $approvedCount + $rejectedCount;

// ============ MESAZHET FLASH ============
$success = $_SESSION['admin_success'] ?? '';
$error   = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

// ============ VARIABLAT E LAYOUT-IT ============
$pageTitle   = 'Kërkesat';
$pageEyebrow = 'Menaxhim';
$pageHeading = '📨 Kërkesat për verifikim firme';
$pageSub     = 'Mirato ose refuzo kërkesat e reja për t\'u bërë mjeshtër i verifikuar.';
$activeNav   = 'requests';

// Header actions: shfaq numrin e kërkesave në pritje
ob_start();
?>
<?php if ($pendingCount > 0): ?>
  <span class="admin-badge admin-badge-warn" style="font-size:13px;padding:8px 16px;">
    ⏳ <?= $pendingCount ?> në pritje
  </span>
<?php endif; ?>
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
  <div class="admin-stat-card admin-stat-warn">
    <div class="admin-stat-icon">⏳</div>
    <div>
      <span class="admin-stat-label">Në pritje</span>
      <strong class="admin-stat-value"><?= $pendingCount ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">✅</div>
    <div>
      <span class="admin-stat-label">Aprovuar</span>
      <strong class="admin-stat-value"><?= $approvedCount ?></strong>
    </div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-icon">❌</div>
    <div>
      <span class="admin-stat-label">Refuzuar</span>
      <strong class="admin-stat-value"><?= $rejectedCount ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">📨</div>
    <div>
      <span class="admin-stat-label">Gjithsej</span>
      <strong class="admin-stat-value"><?= $totalCount ?></strong>
    </div>
  </div>
</section>

<!-- FILTRAT -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📋 Lista e kërkesave</h2>
    <div class="admin-filters" style="margin-bottom:0">
      <a href="?status=pending"  class="<?= $filter === 'pending'  ? 'is-active' : '' ?>">⏳ Në pritje</a>
      <a href="?status=approved" class="<?= $filter === 'approved' ? 'is-active' : '' ?>">✅ Aprovuar</a>
      <a href="?status=rejected" class="<?= $filter === 'rejected' ? 'is-active' : '' ?>">❌ Refuzuar</a>
      <a href="?status=all"      class="<?= $filter === 'all'      ? 'is-active' : '' ?>">📋 Të gjitha</a>
    </div>
  </div>

  <?php if (empty($requests)): ?>
    <div class="admin-empty">
      <div class="admin-empty-icon">📭</div>
      <h3>Nuk ka kërkesa</h3>
      <p>Nuk ka kërkesa për këtë filtër.</p>
    </div>
  <?php else: ?>
    <div class="admin-requests">
      <?php foreach ($requests as $r): ?>
        <div class="request-card">
          <div class="request-head">
            <div class="review-head-left">
              <div class="admin-avatar-cell">
                <?= e(mb_strtoupper(mb_substr($r['first_name'], 0, 1) . mb_substr($r['last_name'], 0, 1))) ?>
              </div>
              <div>
                <strong><?= e($r['company_name']) ?></strong>
                <div class="user-sub"><?= e($r['first_name'] . ' ' . $r['last_name']) ?> · <?= e($r['email']) ?></div>
              </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
              <?php
                $statusLabel = match($r['status']) {
                    'pending'  => '⏳ Në pritje',
                    'approved' => '✅ Aprovuar',
                    'rejected' => '❌ Refuzuar',
                    default    => $r['status'],
                };
                $statusClass = match($r['status']) {
                    'pending'  => 'admin-badge-warn',
                    'approved' => 'admin-badge-success',
                    'rejected' => 'admin-badge-danger',
                    default    => 'admin-badge-muted',
                };
              ?>
              <span class="admin-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
              <small class="admin-muted-text"><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></small>
            </div>
          </div>

          <div class="request-body">
            <p><b>📞 Telefoni:</b> <?= e($r['phone'] ?: $r['user_phone'] ?: '—') ?></p>
            <?php if (!empty($r['company_id'])): ?>
              <p><b>🏢 NUI/BI:</b> <?= e($r['company_id']) ?></p>
            <?php endif; ?>
            <?php if (!empty($r['city_name'])): ?>
              <p><b>📍 Qyteti:</b> <?= e($r['city_name']) ?></p>
            <?php endif; ?>
            <?php if (!empty($r['category_name'])): ?>
              <p><b>🛠️ Kategoria:</b> <?= e($r['category_name']) ?></p>
            <?php endif; ?>
            <?php if (!empty($r['message'])): ?>
              <p><b>📝 Përshkrimi:</b><br><?= nl2br(e($r['message'])) ?></p>
            <?php endif; ?>
          </div>

          <?php if ($r['status'] === 'pending'): ?>
            <form method="post" class="request-actions">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="redirect_status" value="<?= e($filter) ?>">
              <button type="submit" name="action" value="approve" class="admin-btn admin-btn-primary">
                ✅ Aprovo
              </button>
              <button type="button"
                      class="admin-btn admin-btn-danger btn-reject-request"
                      data-id="<?= (int)$r['id'] ?>"
                      data-company="<?= e($r['company_name']) ?>"
                      data-filter="<?= e($filter) ?>">
                ❌ Refuzo
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<script>
// Modal konfirmimi për Refuzim (POST)
document.querySelectorAll('.btn-reject-request').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = btn.dataset.id;
    var company = btn.dataset.company;
    var filter = btn.dataset.filter;

    // Krijojmë formë të fshehur
    var form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML =
      '<input type="hidden" name="id" value="' + id + '">' +
      '<input type="hidden" name="action" value="reject">' +
      '<input type="hidden" name="redirect_status" value="' + filter + '">' +
      '<input type="hidden" name="csrf_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
    document.body.appendChild(form);

    openAdminModal({
      title: 'Refuzo kërkesën?',
      text: 'A jeni i sigurt që dëshironi të refuzoni kërkesën e "' + company + '"? Përdoruesi nuk do të bëhet mjeshtër i verifikuar.',
      icon: '❌',
      href: '#',
      confirmText: '❌ Po, refuzo'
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
