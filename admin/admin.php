<?php
require __DIR__ . '/../config.php';
$admin = requireAdmin();
$settingsOpen = isset($_GET['settings']);
$settingsError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_admin_settings') {
    requireValidCsrfToken();
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($firstName === '' || $lastName === '' || $email === '') {
        $settingsError = 'Emri, mbiemri dhe emaili janë të detyrueshme.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $settingsError = 'Shkruaj një adresë emaili të vlefshme.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $stmt->execute([$email, (int)$admin['id']]);
        if ($stmt->fetch()) {
            $settingsError = 'Kjo adresë emaili përdoret nga një llogari tjetër.';
        } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
            $settingsError = 'Fjalëkalimi i ri duhet të ketë të paktën 8 karaktere.';
        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $settingsError = 'Fjalëkalimi i ri dhe konfirmimi nuk përputhen.';
        } elseif ($newPassword !== '') {
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
            $stmt->execute([(int)$admin['id']]);
            $passwordHash = $stmt->fetchColumn();
            if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
                $settingsError = 'Fjalëkalimi aktual është i pasaktë.';
            }
        }

        if ($settingsError === '') {
            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET first_name=?, last_name=?, email=?, phone=?, password_hash=? WHERE id=? AND role = \'admin\'');
                $stmt->execute([$firstName, $lastName, $email, $phone, password_hash($newPassword, PASSWORD_BCRYPT), (int)$admin['id']]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=? AND role = \'admin\'');
                $stmt->execute([$firstName, $lastName, $email, $phone, (int)$admin['id']]);
            }
            $_SESSION['admin_name'] = $firstName . ' ' . $lastName;
            header('Location: admin.php?settings=1&saved=1');
            exit;
        }
    }
    $settingsOpen = true;
}

// ============ STATISTIKA KRYESORE ============
$totalUsers    = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalArtisans = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'artisan'")->fetchColumn();
$totalClients  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
$pendingReqs   = (int)$pdo->query("SELECT COUNT(*) FROM artisan_requests WHERE status = 'pending'")->fetchColumn();
$totalListings = (int)$pdo->query("SELECT COUNT(*) FROM artisan_profiles")->fetchColumn();
$totalReviews  = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

// ============ KËRKESAT E FUNDIT ============
$recentRequests = $pdo->query("
    SELECT r.*, u.first_name, u.last_name, u.email,
           c.name_sq AS city_name, cat.name_sq AS category_name
    FROM artisan_requests r
    JOIN users u ON u.id = r.user_id
    LEFT JOIN cities c ON c.id = r.city_id
    LEFT JOIN categories cat ON cat.id = r.category_id
    ORDER BY r.created_at DESC
    LIMIT 5
")->fetchAll();

// ============ AKTIVITETI 7-DITOR (PËR GRAFIK) ============
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $days[$day] = [
        'label'    => date('d M', strtotime($day)),
        'users'    => 0,
        'reqs'     => 0,
        'listings' => 0,
    ];
}

$since = date('Y-m-d', strtotime('-6 days'));

$stmt = $pdo->prepare("SELECT DATE(created_at) d, COUNT(*) c FROM users WHERE created_at >= ? GROUP BY DATE(created_at)");
$stmt->execute([$since]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['users'] = (int)$r['c'];
}

$stmt = $pdo->prepare("SELECT DATE(created_at) d, COUNT(*) c FROM artisan_requests WHERE created_at >= ? GROUP BY DATE(created_at)");
$stmt->execute([$since]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['reqs'] = (int)$r['c'];
}

$stmt = $pdo->prepare("SELECT DATE(created_at) d, COUNT(*) c FROM artisan_profiles WHERE created_at >= ? GROUP BY DATE(created_at)");
$stmt->execute([$since]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['listings'] = (int)$r['c'];
}

$chartLabels   = array_column($days, 'label');
$chartUsers    = array_column($days, 'users');
$chartReqs     = array_column($days, 'reqs');
$chartListings = array_column($days, 'listings');

// ============ STATISTIKA KONTEKSTUALE ============
$topCategory = $pdo->query("
    SELECT c.name_sq, c.emoji, COUNT(a.id) AS cnt
    FROM categories c
    LEFT JOIN artisan_profiles a ON a.category_id = c.id
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY cnt DESC
    LIMIT 1
")->fetch();

$topCity = $pdo->query("
    SELECT ci.name_sq, COUNT(a.id) AS cnt
    FROM cities ci
    LEFT JOIN artisan_profiles a ON a.city_id = ci.id
    GROUP BY ci.id
    ORDER BY cnt DESC
    LIMIT 1
")->fetch();

$avgRating = (float)$pdo->query("SELECT COALESCE(AVG(rating), 0) FROM reviews")->fetchColumn();

// ============ TOP 5 MJESHTRIT ============
$topArtisans = $pdo->query("
    SELECT a.id, a.title, a.profession_title, a.company_name,
           a.rating_avg, a.rating_count, a.photo, a.logo,
           c.name_sq AS category_name, ci.name_sq AS city_name
    FROM artisan_profiles a
    LEFT JOIN categories c ON c.id = a.category_id
    LEFT JOIN cities ci ON ci.id = a.city_id
    WHERE a.is_available = 1
    ORDER BY a.rating_avg DESC, a.rating_count DESC
    LIMIT 5
")->fetchAll();

// ============ VARIABLAT E LAYOUT-IT ============
$pageTitle   = $settingsOpen ? 'Cilësimet' : 'Paneli';
$pageEyebrow = $settingsOpen ? 'Llogaria jote' : 'Përmbledhje';
$pageHeading = $settingsOpen ? '⚙️ Cilësimet e administratorit' : '👋 Mirë se erdhe, ' . $admin['first_name'];
$pageSub     = $settingsOpen ? 'Menaxho të dhënat dhe sigurinë e llogarisë së administratorit.' : 'Përmbledhje e shpejtë e platformës ThirrMjeshtrin.';
$activeNav   = $settingsOpen ? 'settings' : 'dashboard';

ob_start();
?>
  <?php if ($pendingReqs > 0): ?>
    <span class="admin-badge admin-badge-warn" style="margin-left:4px;"><?= $pendingReqs ?></span>
  <?php endif; ?>
</a>
<?php
$headerActions = ob_get_clean();

require __DIR__ . '/layout_top.php';
?>

<?php if ($settingsOpen): ?>
<section class="admin-settings-wrap">
  <div class="admin-card admin-settings-card">
    <div class="admin-settings-intro">
      <span class="admin-settings-mark" aria-hidden="true">⚙️</span>
      <div>
        <span class="admin-settings-kicker">KONTROLLI I LLOGARISË</span>
        <h2>Profili i administratorit</h2>
        <p>Përditëso të dhënat e kontaktit ose ndrysho fjalëkalimin.</p>
      </div>
    </div>

    <?php if (isset($_GET['saved'])): ?>
      <div class="admin-alert" role="status">✅ Cilësimet u ruajtën me sukses.</div>
    <?php endif; ?>
    <?php if ($settingsError !== ''): ?>
      <div class="admin-alert admin-alert-error" role="alert"><?= e($settingsError) ?></div>
    <?php endif; ?>

    <form method="post" class="admin-settings-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="save_admin_settings">

      <div class="admin-settings-section">
        <div class="admin-settings-section-title"><span>👤</span><div><h3>Të dhënat personale</h3><p>Informacioni bazë i llogarisë së administratorit.</p></div></div>
        <div class="admin-settings-grid">
          <label class="admin-settings-field"><span>Emri <b>*</b></span><input name="first_name" type="text" required maxlength="80" autocomplete="given-name" value="<?= e($_POST['first_name'] ?? $admin['first_name']) ?>"></label>
          <label class="admin-settings-field"><span>Mbiemri <b>*</b></span><input name="last_name" type="text" required maxlength="80" autocomplete="family-name" value="<?= e($_POST['last_name'] ?? $admin['last_name']) ?>"></label>
          <label class="admin-settings-field"><span>Email <b>*</b></span><input name="email" type="email" required autocomplete="email" value="<?= e($_POST['email'] ?? $admin['email']) ?>"></label>
          <label class="admin-settings-field"><span>Telefoni</span><input name="phone" type="tel" autocomplete="tel" value="<?= e($_POST['phone'] ?? ($admin['phone'] ?? '')) ?>"></label>
        </div>
      </div>

      <div class="admin-settings-section">
        <div class="admin-settings-section-title"><span>🔐</span><div><h3>Siguria e llogarisë</h3><p>Fjalëkalimi aktual kërkohet për ndryshimin e fjalëkalimit.</p></div></div>
        <div class="admin-settings-grid admin-settings-password-grid">
          <label class="admin-settings-field admin-settings-field-wide"><span>Fjalëkalimi aktual</span><input name="current_password" type="password" autocomplete="current-password"></label>
          <label class="admin-settings-field"><span>Fjalëkalimi i ri</span><input name="new_password" type="password" minlength="8" autocomplete="new-password" placeholder="Të paktën 8 karaktere"></label>
          <label class="admin-settings-field"><span>Konfirmo fjalëkalimin</span><input name="confirm_password" type="password" minlength="8" autocomplete="new-password" placeholder="Shkruaje përsëri"></label>
        </div>
      </div>

      <div class="admin-settings-actions">
        <a href="admin.php" class="admin-btn admin-btn-ghost">Kthehu te dashboard-i</a>
        <button type="submit" class="admin-btn admin-btn-primary">💾 Ruaj cilësimet</button>
      </div>
    </form>
  </div>
  <aside class="admin-card admin-settings-tip">
    <div class="admin-settings-tip-icon">🛡️</div>
    <h3>Siguro llogarinë</h3>
    <p>Përdor një fjalëkalim të veçantë dhe mos e ndaj me persona të tjerë.</p>
    <div class="admin-settings-tip-meta"><span>👤</span><div><small>Kyçur si</small><strong><?= e($admin['first_name'] . ' ' . $admin['last_name']) ?></strong></div></div>
  </aside>
</section>
<?php else: ?>

<!-- ================= STATS KRYESORE ================= -->
<section class="admin-stats-grid">
  <div class="admin-stat-card">
    <div class="admin-stat-icon">👥</div>
    <div>
      <span class="admin-stat-label">Përdorues</span>
      <strong class="admin-stat-value"><?= $totalUsers ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-warn">
    <div class="admin-stat-icon">⏳</div>
    <div>
      <span class="admin-stat-label">Kërkesa në pritje</span>
      <strong class="admin-stat-value"><?= $pendingReqs ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">📋</div>
    <div>
      <span class="admin-stat-label">Shpallje</span>
      <strong class="admin-stat-value"><?= $totalListings ?></strong>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">⭐</div>
    <div>
      <span class="admin-stat-label">Vlerësime</span>
      <strong class="admin-stat-value"><?= $totalReviews ?></strong>
    </div>
  </div>
</section>

<!-- ================= 3 STAT-KARTELA KONTEKSTUALE ================= -->
<section class="admin-stats-grid" style="grid-template-columns: repeat(3, 1fr);">
  <div class="admin-stat-card">
    <div class="admin-stat-icon"><?= e($topCategory['emoji'] ?? '🛠️') ?></div>
    <div>
      <span class="admin-stat-label">Kategoria #1</span>
      <strong class="admin-stat-value" style="font-size:16px;"><?= e($topCategory['name_sq'] ?? '—') ?></strong>
      <small style="display:block; font-size:11.5px; color:var(--text-muted); margin-top:2px;">
        <?= (int)($topCategory['cnt'] ?? 0) ?> shpallje
      </small>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-info">
    <div class="admin-stat-icon">📍</div>
    <div>
      <span class="admin-stat-label">Qyteti #1</span>
      <strong class="admin-stat-value" style="font-size:16px;"><?= e($topCity['name_sq'] ?? '—') ?></strong>
      <small style="display:block; font-size:11.5px; color:var(--text-muted); margin-top:2px;">
        <?= (int)($topCity['cnt'] ?? 0) ?> mjeshtër
      </small>
    </div>
  </div>
  <div class="admin-stat-card admin-stat-success">
    <div class="admin-stat-icon">⭐</div>
    <div>
      <span class="admin-stat-label">Vlerësimi mesatar</span>
      <strong class="admin-stat-value"><?= number_format($avgRating, 2) ?></strong>
      <small style="display:block; font-size:11.5px; color:var(--text-muted); margin-top:2px;">
        nga <?= $totalReviews ?> vlerësime
      </small>
    </div>
  </div>
</section>

<!-- ================= GRAFIK 7-DITOR ================= -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📈 Aktiviteti i platformës (7 ditët e fundit)</h2>
    <div style="display:flex; gap:14px; font-size:12px; color:var(--text-muted); flex-wrap:wrap;">
      <span><span style="display:inline-block; width:10px; height:10px; background:#B8860B; border-radius:50%; margin-right:4px;"></span>Përdorues</span>
      <span><span style="display:inline-block; width:10px; height:10px; background:#2563EB; border-radius:50%; margin-right:4px;"></span>Kërkesa</span>
      <span><span style="display:inline-block; width:10px; height:10px; background:#10B981; border-radius:50%; margin-right:4px;"></span>Shpallje</span>
    </div>
  </div>
  <div style="position:relative; height:300px;">
    <canvas id="platformChart"></canvas>
  </div>
</section>

<!-- ================= TOP 5 MJESHTRIT ================= -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">🏆 Top 5 mjeshtrit</h2>
    <a href="listings.php" class="admin-btn admin-btn-primary admin-btn-sm">Shiko të gjithë</a>
  </div>

  <?php if (empty($topArtisans)): ?>
    <div class="admin-empty">
      <div class="admin-empty-icon">🏆</div>
      <h3>Nuk ka mjeshtër ende</h3>
      <p>Top 5 mjeshtrit me vlerësim më të lartë do të shfaqen këtu.</p>
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:50px;">#</th>
            <th>Mjeshtri</th>
            <th>Kategoria</th>
            <th>Qyteti</th>
            <th>Vlerësimi</th>
            <th class="text-right">Veprime</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($topArtisans as $i => $a): ?>
            <tr>
              <td>
                <span class="admin-id-chip" style="<?= $i === 0 ? 'background:linear-gradient(135deg, var(--gold), var(--gold-dark)); color:#fff;' : '' ?>">
                  <?= $i === 0 ? '🥇' : ($i === 1 ? '🥈' : ($i === 2 ? '🥉' : '#' . ($i + 1))) ?>
                </span>
              </td>
              <td data-label="Mjeshtri">
                <div class="admin-listing-cell">
                  <?php if (!empty($a['photo'])): ?>
                    <img src="../uploads/<?= e($a['photo']) ?>" alt="" class="listing-thumb">
                  <?php elseif (!empty($a['logo'])): ?>
                    <img src="../uploads/<?= e($a['logo']) ?>" alt="" class="listing-thumb">
                  <?php else: ?>
                    <div class="listing-thumb listing-thumb-empty">🔧</div>
                  <?php endif; ?>
                  <div>
                    <a href="../post.php?id=<?= (int)$a['id'] ?>" target="_blank" class="listing-title">
                      <?= e($a['title'] ?: $a['profession_title']) ?>
                    </a>
                    <?php if (!empty($a['company_name'])): ?>
                      <div class="user-sub">🏢 <?= e($a['company_name']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td data-label="Kategoria">🛠️ <?= e($a['category_name'] ?? '—') ?></td>
              <td data-label="Qyteti">📍 <?= e($a['city_name'] ?? '—') ?></td>
              <td data-label="Vlerësimi">
                <?php if ((int)$a['rating_count'] > 0): ?>
                  <span class="admin-badge admin-badge-success">
                    ⭐ <?= number_format((float)$a['rating_avg'], 1) ?> (<?= (int)$a['rating_count'] ?>)
                  </span>
                <?php else: ?>
                  <span class="admin-badge admin-badge-muted">Pa vlerësim</span>
                <?php endif; ?>
              </td>
              <td data-label="Veprime" class="admin-actions-cell text-right">
                <a href="../post.php?id=<?= (int)$a['id'] ?>" target="_blank" class="admin-icon-btn" title="Shiko publikun">👁️</a>
                <a href="listings.php?q=<?= urlencode($a['title'] ?: $a['profession_title']) ?>" class="admin-icon-btn admin-icon-warn" title="Menaxho">✏️</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- ================= KËRKESAT E FUNDIT ================= -->
<section class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">📨 Kërkesat e fundit për firmë</h2>
    <a href="requests.php" class="admin-btn admin-btn-primary admin-btn-sm">🔔 Shiko të gjitha</a>
  </div>

  <?php if (empty($recentRequests)): ?>
    <div class="admin-empty">
      <div class="admin-empty-icon">📭</div>
      <h3>Nuk ka kërkesa</h3>
      <p>Kërkesat e reja do të shfaqen këtu.</p>
    </div>
  <?php else: ?>
    <div class="admin-requests">
      <?php foreach ($recentRequests as $r): ?>
        <div class="request-card">
          <div class="request-head">
            <div>
              <strong><?= e($r['company_name']) ?></strong>
              <span class="request-status status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            </div>
            <small class="admin-muted-text"><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></small>
          </div>
          <div class="request-body">
            <p><b>Personi:</b> <?= e($r['first_name'] . ' ' . $r['last_name']) ?> (<?= e($r['email']) ?>)</p>
            <?php if ($r['city_name']): ?><p><b>Qyteti:</b> <?= e($r['city_name']) ?></p><?php endif; ?>
            <?php if ($r['category_name']): ?><p><b>Kategoria:</b> <?= e($r['category_name']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
  var ctx = document.getElementById('platformChart');
  if (!ctx) return;

  var isDark = document.documentElement.classList.contains('dark');
  var textColor = isDark ? '#A8A093' : '#666054';
  var gridColor = isDark ? 'rgba(224, 174, 59, 0.15)' : 'rgba(184, 134, 11, 0.12)';

  var chart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [
        {
          label: '👥 Përdorues të re',
          data: <?= json_encode($chartUsers) ?>,
          borderColor: '#B8860B',
          backgroundColor: 'rgba(184, 134, 11, 0.15)',
          tension: 0.4,
          fill: true,
          pointRadius: 4,
          pointHoverRadius: 6
        },
        {
          label: '📨 Kërkesa të re',
          data: <?= json_encode($chartReqs) ?>,
          borderColor: '#2563EB',
          backgroundColor: 'rgba(37, 99, 235, 0.15)',
          tension: 0.4,
          fill: true,
          pointRadius: 4,
          pointHoverRadius: 6
        },
        {
          label: '📋 Shpallje të re',
          data: <?= json_encode($chartListings) ?>,
          borderColor: '#10B981',
          backgroundColor: 'rgba(16, 185, 129, 0.15)',
          tension: 0.4,
          fill: true,
          pointRadius: 4,
          pointHoverRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: isDark ? '#1E1B16' : '#FFFFFF',
          titleColor: isDark ? '#F2EEE4' : '#1F1D1A',
          bodyColor: isDark ? '#A8A093' : '#666054',
          borderColor: isDark ? 'rgba(224, 174, 59, 0.3)' : 'rgba(184, 134, 11, 0.2)',
          borderWidth: 1,
          padding: 12,
          cornerRadius: 10
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: textColor, font: { size: 11 } }
        },
        y: {
          beginAtZero: true,
          grid: { color: gridColor },
          ticks: { color: textColor, precision: 0, font: { size: 11 } }
        }
      }
    }
  });

  // Rifresko ngjyrat kur ndryshon tema
  var observer = new MutationObserver(function () {
    var dark = document.documentElement.classList.contains('dark');
    chart.options.scales.x.ticks.color = dark ? '#A8A093' : '#666054';
    chart.options.scales.y.ticks.color = dark ? '#A8A093' : '#666054';
    chart.options.scales.y.grid.color = dark ? 'rgba(224, 174, 59, 0.15)' : 'rgba(184, 134, 11, 0.12)';
    chart.options.plugins.tooltip.backgroundColor = dark ? '#1E1B16' : '#FFFFFF';
    chart.options.plugins.tooltip.titleColor = dark ? '#F2EEE4' : '#1F1D1A';
    chart.options.plugins.tooltip.bodyColor = dark ? '#A8A093' : '#666054';
    chart.update();
  });
  observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
})();
</script>

<?php require __DIR__ . '/layout_bottom.php'; ?>
