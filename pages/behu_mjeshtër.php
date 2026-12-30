<?php
require_once __DIR__ . '/../includes/config.php';
$user = currentUser();

if (!$user) { header('Location: login.php'); exit; }

if ($user['role'] === 'artisan' && (int)($user['is_verified'] ?? 0) === 1) {
    header('Location: dashboard.php'); exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$cities     = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();

$success = false;
$error = '';

$pending = $pdo->prepare("SELECT COUNT(*) FROM artisan_requests WHERE user_id = ? AND status = 'pending'");
$pending->execute([$user['id']]);
$hasPending = (int)$pending->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasPending) {
    $company_name = trim($_POST['company_name'] ?? '');
    $company_id   = trim($_POST['company_id'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $city_id      = (int)($_POST['city_id'] ?? 0);
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $message      = trim($_POST['message'] ?? '');

    if ($company_name === '' || strlen($phone) < 8) {
        $error = 'Plotëso emrin e firmës dhe një telefon valid.';
    } else {
        $pdo->prepare("
            INSERT INTO artisan_requests
                (user_id, company_name, company_id, phone, city_id, category_id, message, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ")->execute([
            $user['id'], $company_name, $company_id, $phone,
            $city_id ?: null, $category_id ?: null, $message
        ]);
        $success = true;
        $hasPending = true;
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bëhu mjeshtër — ThirrMjeshtrin</title>

<!-- ANTI-FLASH -->
<script>
(function () {
    var t = localStorage.getItem('theme') || 'light';
    if (t === 'dark') {
        document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-theme', 'light');
    }
})();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="assets/css/theme.css">
<link rel="stylesheet" href="assets/css/behu_mjeshtër.css?v=1">
</head>
<body class="bm-body">

<!-- HEADER -->
<header class="bm-header">
    <div class="bm-container bm-header-inner">
        <a href="welcome.php" class="bm-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="bm-logo-img"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="bm-logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
        </a>
        <nav class="bm-nav">
            <a href="welcome.php">🏠 Ballina</a>
            <a href="dashboard.php">📋 Paneli im</a>
            <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
            <button type="button" id="themeToggle" class="bm-theme-toggle" aria-label="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="bm-main">
  <div class="bm-container bm-narrow">

    <section class="bm-hero">
      <span class="bm-eyebrow">🔒 Verifikim firme</span>
      <h1>Bëhu <span class="bm-grad">mjeshtër i verifikuar</span></h1>
      <p class="bm-lead">Dorëzo të dhënat e firmës tënde. Admini do ta shqyrtojë dhe do të aktivizojë llogarinë si mjeshtër me të drejta publikimi.</p>
    </section>

    <?php if ($success): ?>
      <div class="bm-alert bm-alert-success">
        <span class="bm-alert-icon">✅</span>
        <div>
          <strong>Kërkesa u dërgua me sukses!</strong>
          <p>Admini do ta shqyrtojë firmën tënde dhe do të aktivizojë llogarinë si mjeshtër.</p>
        </div>
      </div>
    <?php elseif ($hasPending && !$success): ?>
      <div class="bm-alert bm-alert-info">
        <span class="bm-alert-icon">⏳</span>
        <div>
          <strong>Kërkesa jote është në pritje.</strong>
          <p>Admini do ta shqyrtojë firmën tënde së shpejti. Do të njoftohesh kur të aprovohet.</p>
        </div>
      </div>
    <?php elseif ($error): ?>
      <div class="bm-alert bm-alert-error">
        <span class="bm-alert-icon">⚠️</span>
        <div><strong>Gabim:</strong> <?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <?php if (!$hasPending): ?>
    <form method="post" class="bm-card" novalidate>

      <div class="bm-card-head">
        <div class="bm-step">1</div>
        <div>
          <h2>Të dhënat e firmës</h2>
          <p>Plotëso informacionin bazë të biznesit tënd.</p>
        </div>
      </div>

      <div class="bm-grid">
        <div class="bm-field bm-field-full">
          <label for="company_name">Emri i firmës <span class="bm-req">*</span></label>
          <input id="company_name" type="text" name="company_name" required maxlength="150"
                 placeholder="P.sh. ElektroPro" value="<?= e($_POST['company_name'] ?? '') ?>">
        </div>

        <div class="bm-field">
          <label for="company_id">Numri i biznesit (NUI/BI)</label>
          <input id="company_id" type="text" name="company_id" maxlength="50"
                 placeholder="P.sh. 123456789" value="<?= e($_POST['company_id'] ?? '') ?>">
        </div>

        <div class="bm-field">
          <label for="phone">Telefoni <span class="bm-req">*</span></label>
          <input id="phone" type="tel" name="phone" required
                 placeholder="+381 6X XXX XXXX" value="<?= e($_POST['phone'] ?? ($user['phone'] ?? '')) ?>">
        </div>

        <div class="bm-field">
          <label for="city_id">Qyteti</label>
          <select id="city_id" name="city_id">
            <option value="">Zgjedh</option>
            <?php foreach ($cities as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['city_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="bm-field">
          <label for="category_id">Kategoria kryesore</label>
          <select id="category_id" name="category_id">
            <option value="">Zgjedh</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="bm-field bm-field-full">
          <label for="message">Përshkrim i shkurtër</label>
          <textarea id="message" name="message" rows="4"
                    placeholder="Çfarë shërbimesh ofron firma juaj?"><?= e($_POST['message'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="bm-actions">
        <button type="submit" class="bm-btn bm-btn-primary">📤 Dërgo kërkesën</button>
        <a href="welcome.php" class="bm-btn">Anulo</a>
      </div>

    </form>
    <?php endif; ?>

    <section class="bm-info">
      <div class="bm-info-card">
        <span class="bm-info-icon">✅</span>
        <h3>Pse verifikim?</h3>
        <p>Vetëm mjeshtrit me firmë të verifikuar mund të publikojnë shërbime, për të mbrojtur klientët nga shpalljet e rreme.</p>
      </div>
      <div class="bm-info-card">
        <span class="bm-info-icon">⏱️</span>
        <h3>Sa zgjat?</h3>
        <p>Admini e shqyrton kërkesën brenda 24–48 orësh. Do të njoftohesh me email kur aprovohet.</p>
      </div>
      <div class="bm-info-card">
        <span class="bm-info-icon">🛠️</span>
        <h3>Çfarë fiton?</h3>
        <p>Publiko shpallje me deri në 10 foto, shfaqju klientëve në qytetin tënd dhe merr kontakte direkt.</p>
      </div>
    </section>

  </div>
</main>

<footer class="bm-footer">
  <div class="bm-container bm-footer-inner">
    <p>© <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!</p>
    <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank" rel="noopener">NeexCodee</a></p>
  </div>
</footer>

<script>
(function () {
    var menu = document.getElementById('menuToggle');
    if (menu) { menu.addEventListener('click', function () { document.body.classList.toggle('bm-nav-open'); }); }
})();
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>