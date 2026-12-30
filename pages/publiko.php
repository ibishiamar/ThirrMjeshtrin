<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();

if (!$user) {
    $_SESSION['error'] = 'Duhet të kyçesh për të publikuar një shpallje.';
    header('Location: login.php');
    exit;
}

if (
    $user['role'] !== 'artisan' ||
    (int)($user['is_verified'] ?? 0) !== 1 ||
    ($user['status'] ?? '') !== 'active'
) {
    $_SESSION['error'] = 'Vetëm mjeshtrit me firmë të verifikuar mund të publikojnë shërbime.';
    header('Location: behu_mjeshtër.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$cities     = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();

$old    = $_SESSION['publiko_old'] ?? [];
$errors = $_SESSION['publiko_errors'] ?? [];
unset($_SESSION['publiko_old'], $_SESSION['publiko_errors']);

$catIcons = [
    'Elektricist' => '⚡', 'Hidraulik' => '💧', 'Mekanik' => '🔧',
    'Murator' => '🧱', 'Bojaxhi' => '🎨', 'Marangoz' => '🪚',
    'Instalues' => '🔩', 'Klimatizim' => '❄️', 'Pastrim' => '🧹',
    'Renovim' => '🏠', 'Kopshtar' => '🌿',
];
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Publiko shpallje — ThirrMjeshtrin</title>
    <script>
        (function () {
            var t = localStorage.getItem('theme') || 'light';
            if (t === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/publiko.css?v=2">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a href="welcome.php" class="logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
        </a>
        <nav>
            <a href="welcome.php">Ballina</a>
            <a href="dashboard.php">📋 Paneli im</a>
            <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="publish-page">
  <div class="container">
    <section class="publish-hero">
      <span class="hero-eyebrow">📋 Shpallje e re</span>
      <h1>Publiko <span class="grad">shërbimin tënd</span> te klientët</h1>
      <p class="lead">Plotëso informacionin, ngarko foto dhe shfaqju klientëve në qytetin tënd.</p>
    </section>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <strong>Duhet të rregullosh:</strong>
        <ul>
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="publiko_process.php" enctype="multipart/form-data" class="publish-form" id="publishForm" novalidate>

      <section class="form-card">
        <div class="form-card-head">
          <div class="step-badge">1</div>
          <div><h2>Informacioni bazë</h2><p>Çfarë shërbimi ofron dhe ku?</p></div>
        </div>
        <div class="form-grid">
          <div class="field field-full">
            <label for="title">Titulli i shërbimit <span class="req">*</span></label>
            <input id="title" type="text" name="title" required maxlength="120"
                   placeholder="P.sh. Elektricist i certifikuar — instalime shtëpiake"
                   value="<?= e($old['title'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="category_id">Kategoria <span class="req">*</span></label>
            <select id="category_id" name="category_id" required>
              <option value="">Zgjedh kategorinë</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)($old['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= $catIcons[$c['name_sq']] ?? '🛠️' ?> <?= e($c['name_sq']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="city_id">Qyteti <span class="req">*</span></label>
            <select id="city_id" name="city_id" required>
              <option value="">Zgjedh qytetin</option>
              <?php foreach ($cities as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)($old['city_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= e($c['name_sq']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="company_name">Emri i biznesit</label>
            <input id="company_name" type="text" name="company_name" maxlength="120"
                   placeholder="P.sh. ElektroPro" value="<?= e($old['company_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="profession_title">Profesioni</label>
            <input id="profession_title" type="text" name="profession_title" maxlength="80"
                   placeholder="P.sh. Elektricist" value="<?= e($old['profession_title'] ?? '') ?>">
          </div>
        </div>
      </section>

      <section class="form-card">
        <div class="form-card-head">
          <div class="step-badge">2</div>
          <div><h2>Përshkrimi &amp; çmimi</h2><p>Trego klientëve çfarë ofron.</p></div>
        </div>
        <div class="form-grid">
          <div class="field field-full">
            <label for="description">Përshkrimi <span class="req">*</span></label>
            <textarea id="description" name="description" required rows="5" maxlength="1500"
                      placeholder="P.sh. Ofroj instalime të plota elektrike për shtëpi dhe biznese..."><?= e($old['description'] ?? '') ?></textarea>
            <div class="field-meta">
              <small class="hint">Minimumi 30 karaktere. Përmend përvojën dhe garancinë.</small>
              <small class="counter" data-counter-for="description">0 / 1500</small>
            </div>
          </div>
          <div class="field">
            <label for="price_from">Çmimi fillestar</label>
            <div class="input-addon">
              <input id="price_from" type="number" name="price_from" min="0" step="100"
                     placeholder="P.sh. 3000" value="<?= e($old['price_from'] ?? '') ?>">
              <span class="addon">RSD</span>
            </div>
          </div>
          <div class="field">
            <label for="phone">Telefoni <span class="req">*</span></label>
            <input id="phone" type="tel" name="phone" required
                   placeholder="+381 6X XXX XXXX"
                   value="<?= e($old['phone'] ?? ($user['phone'] ?? '')) ?>">
          </div>
        </div>
      </section>

      <section class="form-card">
        <div class="form-card-head">
          <div class="step-badge">3</div>
          <div><h2>Fotografitë</h2><p>Ngarko deri në 10 foto. E para është kryesore.</p></div>
        </div>
        <div class="dropzone" id="dropzone" tabindex="0" role="button">
          <input type="file" id="photoInput" name="photos[]" accept="image/*" multiple hidden>
          <div class="dropzone-inner">
            <span class="dropzone-icon">📸</span>
            <strong>Zvarrit fotografi këtu</strong>
            <span>ose <em>kliko për të zgjedhur</em></span>
            <small>JPG, PNG, WEBP · max 5 MB secila · max 10 foto</small>
          </div>
        </div>
        <div class="photo-preview" id="photoPreview"></div>
        <p class="photo-counter"><span id="photoCount">0</span> / 10 foto të zgjedhura</p>
      </section>

      <section class="form-card form-card-review">
        <div class="form-card-head">
          <div class="step-badge">4</div>
          <div><h2>Konfirmo &amp; publiko</h2><p>Shiko parapamjen dhe publiko.</p></div>
        </div>
        <div class="review-grid">
          <div class="review-preview">
            <div class="preview-label">Parapamja e kartelës</div>
            <article class="preview-card">
              <div class="preview-media" id="previewMedia"><span class="no-photo">🔧</span></div>
              <div class="preview-body">
                <p class="preview-company" id="previewCompany"></p>
                <h3 id="previewTitle">Titulli i shërbimit</h3>
                <p class="preview-meta" id="previewCategory">🛠️ Kategoria</p>
                <p class="preview-meta" id="previewCity">📍 Qyteti</p>
                <p class="preview-price" id="previewPrice" hidden>— RSD</p>
                <p class="preview-desc" id="previewDesc">Përshkrimi...</p>
              </div>
            </article>
          </div>
          <div class="review-check">
            <label class="checkbox">
              <input type="checkbox" id="confirmTerms" required>
              <span>Konfirmoj që informacioni është i saktë.</span>
            </label>
            <button type="submit" class="btn btn-primary btn-lg btn-publish" id="publishBtn">🚀 Publiko shpalljen</button>
            <a href="dashboard.php" class="btn btn-lg btn-ghost">Anulo</a>
          </div>
        </div>
      </section>

    </form>
  </div>
</main>

<script src="assets/js/theme.js"></script>
<script src="assets/js/publiko.js?v=2"></script>
</body>
</html>