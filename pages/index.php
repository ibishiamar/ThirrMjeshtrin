<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();

$q        = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$city     = (int)($_GET['city'] ?? 0);

$cityCoords = [
    'bujanoc' => ['lat' => 42.4597, 'lng' => 21.7139],
    'presheve' => ['lat' => 42.3078, 'lng' => 21.6478],
    'medvegje' => ['lat' => 42.84306, 'lng' => 21.58333],
    'vranje' => ['lat' => 42.5514, 'lng' => 21.9003],
];

/* ============================================================
   FUNKSIONI PËR IKONAT E KATEGORIVE (100 kategori)
   ============================================================ */
if (!function_exists('getCategoryEmoji')) {
    function getCategoryEmoji(array $c): string
    {
        if (!empty($c['emoji'])) {
            return (string)$c['emoji'];
        }

        $iconMap = [
            'zap' => '⚡', 'droplet' => '💧', 'wrench' => '🔧', 'brick-wall' => '🧱',
            'paint-roller' => '🎨', 'hammer' => '🪚', 'flame' => '🔥', 'wind' => '❄️',
            'car' => '🚗', 'car-front' => '🚗', 'sparkles' => '🧹', 'leaf' => '🌿',
            'package' => '📦', 'plug' => '🔌', 'building-2' => '🏗️', 'briefcase' => '💼',
            'coffee' => '☕', 'utensils' => '🍽️', 'bed' => '🏨', 'scissors' => '💇',
            'pill' => '💊', 'paw-print' => '🐾', 'scale' => '⚖️', 'calculator' => '🧮',
            'plane' => '✈️', 'truck' => '🚚', 'camera' => '📸', 'dumbbell' => '🏋️',
            'graduation-cap' => '🎓', 'baby' => '👶', 'sofa' => '🛋️', 'construction' => '🏗️',
            'waves' => '🏊', 'shield' => '🛡️', 'megaphone' => '📢', 'monitor' => '💻',
            'code' => '👨‍💻', 'ruler' => '📐', 'hard-hat' => '👷', 'mountain' => '⛰️',
            'map' => '🗺️', 'palette' => '🎨', 'armchair' => '🪑', 'app-window' => '🪟',
            'key' => '🔑', 'arrow-up-down' => '🛗', 'door-open' => '🚪', 'shield-check' => '🛡️',
            'wifi' => '📶', 'satellite' => '📡', 'sun' => '☀️', 'thermometer' => '🌡️',
            'snowflake' => '❄️', 'spray-can' => '🧴', 'bug' => '🐜', 'bike' => '🏍️',
            'bus' => '🚐', 'warehouse' => '🏭', 'heart' => '💍', 'video' => '🎥',
            'music' => '🎧', 'cake' => '🎂', 'party-popper' => '🎈', 'hand-platter' => '🤵',
            'users' => '👥', 'languages' => '🌐', 'stamp' => '📜', 'share-2' => '📱',
            'pen-tool' => '✍️', 'smartphone' => '📱', 'search' => '🔍', 'printer' => '🖨️',
            'signpost' => '🪧', 'music-2' => '💒', 'calendar' => '📅', 'recycle' => '♻️',
            'droplets' => '💧', 'circle-dot' => '⭕', 'thermometer-sun' => '🔥',
        ];

        $icon = trim((string)($c['icon'] ?? ''));
        if ($icon !== '' && isset($iconMap[$icon])) {
            return $iconMap[$icon];
        }
        return '🛠️';
    }
}

/* ============================================================
   KËRKIMI I MJESHTËRVE
   ============================================================ */
$sql = "SELECT a.*, u.first_name, u.last_name,
               c.name_sq AS category_name,
               c.emoji AS category_emoji,
               ci.name_sq AS city_name,
               ci.slug AS city_slug,
               (SELECT COUNT(*) FROM listing_images WHERE listing_id = a.id) AS photo_count
        FROM artisan_profiles a
        JOIN users u ON u.id = a.user_id
        LEFT JOIN categories c ON c.id = a.category_id
        LEFT JOIN cities ci ON ci.id = a.city_id
        WHERE u.status = 'active' AND a.is_available = 1";
$params = [];

if ($q !== '') {
    $sql .= " AND (a.title LIKE ? OR a.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR a.company_name LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($category > 0) {
    $sql .= " AND a.category_id = ?";
    $params[] = $category;
}
if ($city > 0) {
    $sql .= " AND a.city_id = ?";
    $params[] = $city;
}

$sql .= " ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artisans = $stmt->fetchAll();
$hasActiveSearch = $q !== '' || $category > 0 || $city > 0;

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll();
$cities     = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();

foreach ($artisans as &$a) {
    if (!empty($a['latitude']) && !empty($a['longitude'])) {
        $a['lat'] = (float)$a['latitude'];
        $a['lng'] = (float)$a['longitude'];
    } elseif (!empty($a['city_slug']) && isset($cityCoords[$a['city_slug']])) {
        $a['lat'] = $cityCoords[$a['city_slug']]['lat'];
        $a['lng'] = $cityCoords[$a['city_slug']]['lng'];
    } else {
        $a['lat'] = null;
        $a['lng'] = null;
    }
}
unset($a);

$totalArtisans   = (int)$pdo->query("SELECT COUNT(*) FROM artisan_profiles a JOIN users u ON u.id = a.user_id WHERE a.is_available = 1 AND u.status = 'active'")->fetchColumn();
$totalCities     = (int)$pdo->query("SELECT COUNT(*) FROM cities WHERE is_active = 1")->fetchColumn();
$totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE is_active = 1")->fetchColumn();
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gjej mjeshtrin e duhur — ThirrMjeshtrin</title>

  <meta name="description" content="Kërko mjeshtër në Bujanoc, Preshevë, Medvegjë dhe Vranjë. Elektricist, hidraulik, mekanik — kontakto direkt!">
  <meta property="og:title" content="Gjej mjeshtrin e duhur — ThirrMjeshtrin">
  <meta property="og:description" content="Platforma më e thjeshtë për të gjetur mjeshtër në qytetin tënd.">
  <meta property="og:image" content="assets/logo/logobioweb.png">
  <meta property="og:type" content="website">

  <!-- ANTI-FLASH: para CSS-së -->
  <script>
    (function () {
      var theme = localStorage.getItem('theme');
      if (!theme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        theme = 'dark';
      }
      if (theme === 'dark') {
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

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <link rel="stylesheet" href="assets/css/theme.css">
  <link rel="stylesheet" href="assets/css/index.css?v=4">
  <link rel="stylesheet" href="assets/css/animations.css?v=1.0">
  <link rel="stylesheet" href="assets/css/hero-promo.css?v=2">
</head>
<body>

<!-- SPLASH SCREEN -->
<div id="splash-screen" class="splash-screen">
  <div class="splash-content">
    <div class="splash-logo">
      <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
      <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
    </div>
    <p class="splash-tagline">Një thirrje, një mjeshtër!</p>
    <div class="splash-loader">
      <div class="splash-dot"></div>
      <div class="splash-dot"></div>
      <div class="splash-dot"></div>
    </div>
    <div class="splash-bar"><div class="splash-bar-fill"></div></div>
  </div>
</div>

<!-- HEADER -->
<header class="site-header">
  <div class="container header-inner">
    <a href="index.php" class="logo" aria-label="ThirrMjeshtrin — Ballina">
      <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
           onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
      <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
      <span class="logo-tagline">Një thirrje, një mjeshtër!</span>
    </a>

    <button class="menu-toggle" id="menuToggle" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <nav id="mainNav" class="main-nav">
      <a href="index.php">Ballina</a>
      <a href="#popular-categories">Kategoritë</a>
      <a href="#artisans">Gjej mjeshtrin</a>
      <?php if ($user): ?>
        <?php if ($user['role'] === 'artisan'): ?>
          <a href="dashboard.php">📋 Paneli im</a>
        <?php elseif ($user['role'] === 'admin'): ?>
          <a href="admin/index.php">⚙️ Admin</a>
        <?php endif; ?>
        <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
      <?php else: ?>
        <a href="login.php">Kyçu</a>
        <a href="register.php" class="btn btn-primary btn-sm">Regjistrohu</a>
      <?php endif; ?>
      <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
        <span class="theme-icon">🌙</span>
      </button>
    </nav>
  </div>
</header>

<main>

  <!-- HERO -->
  <section class="hero-premium" id="hero">
    <div class="container hero-grid">
      <div class="hero-content">
        <span class="hero-eyebrow">🔍 Kërko mjeshtrin</span>
        <h1>Shpall <span class="grad">Punën</span> Tuaj për mjeshtër</h1>
        <p class="lead">
          Elektricist, hidraulik, mekanik apo profesionist tjetër? Gjej ekspertin në qytetin tënd.
        </p>
        <div class="hero-stats">
          <div class="hero-stat"><strong><?= $totalArtisans ?></strong><span>Mjeshtër aktivë</span></div>
          <div class="hero-stat"><strong><?= $totalCities ?></strong><span>Qytete</span></div>
          <div class="hero-stat"><strong><?= $totalCategories ?></strong><span>Kategori</span></div>
        </div>
      </div>
      <div class="hero-ad-stage" aria-label="Gjej një profesionist afër teje">
        <div class="hero-ad-orbit hero-ad-orbit-one" aria-hidden="true"></div>
        <div class="hero-ad-orbit hero-ad-orbit-two" aria-hidden="true"></div>
        <div class="hero-ad-card">
          <div class="hero-ad-card-top"><span class="hero-ad-live-dot"></span> Zgjidhje afër teje <span class="hero-ad-spark" aria-hidden="true">✦</span></div>
          <div class="hero-ad-illustration" aria-hidden="true">
            <span class="hero-ad-tool hero-ad-tool-left">🔧</span>
            <span class="hero-ad-house">🏠</span>
            <span class="hero-ad-tool hero-ad-tool-right">⚡</span>
            <span class="hero-ad-check">✓</span>
          </div>
          <div class="hero-ad-card-copy">
            <span class="hero-ad-kicker">NJË KËRKIM. MË SHUMË MUNDËSI.</span>
            <h2>Problemi yt, mjeshtri i duhur.</h2>
            <p>Gjej profesionistë sipas shërbimit dhe qytetit.</p>
          </div>
          <div class="hero-ad-location"><span aria-hidden="true">📍</span><div><strong>Në qytetin tënd</strong><small>Kontakto mjeshtrin direkt</small></div></div>
          <a class="hero-ad-cta" href="#search">Fillo kërkimin <span aria-hidden="true">↗</span></a>
        </div>
      </div>
    </div>
  </section>

  <!-- SEARCH -->
  <section class="search-section" id="search">
    <div class="container">
      <form method="get" action="#artisans" class="search-box-premium" role="search">
        <div class="search-field">
          <label for="q-input">Çfarë shërbimi kërkon?</label>
          <input id="q-input" type="text" name="q" placeholder="P.sh. Elektricist, hidraulik..." value="<?= e($q) ?>">
        </div>
        <div class="search-field">
          <label for="city-select">Qyteti</label>
          <select id="city-select" name="city">
            <option value="">Të gjitha qytetet</option>
            <?php foreach ($cities as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $city === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="search-field">
          <label>Kategoria</label>
          <div class="custom-select" id="categoryDropdown">
            <input type="hidden" name="category" id="category-input" value="<?= $category > 0 ? $category : '' ?>">
            <button type="button" class="custom-select-trigger" aria-haspopup="listbox">
              <span class="selected-label">
                <?php
                if ($category > 0) {
                    $sel = null;
                    foreach ($categories as $c) {
                        if ((int)$c['id'] === $category) { $sel = $c; break; }
                    }
                    if ($sel) {
                        echo e(getCategoryEmoji($sel) . ' ' . $sel['name_sq']);
                    } else {
                        echo '📂 Të gjitha kategoritë';
                    }
                } else {
                    echo '📂 Të gjitha kategoritë';
                }
                ?>
              </span>
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>
            <div class="custom-select-menu" role="listbox">
              <input type="text" class="custom-select-search" placeholder="🔍 Kërko kategori...">
              <div class="custom-select-option <?= $category === 0 ? 'selected' : '' ?>"
                   data-value="" data-label="Të gjitha kategoritë" role="option">
                <span class="emoji">📂</span>
                <span>Të gjitha kategoritë</span>
              </div>
              <?php foreach ($categories as $c):
                $emoji = getCategoryEmoji($c);
              ?>
                <div class="custom-select-option <?= $category === (int)$c['id'] ? 'selected' : '' ?>"
                     data-value="<?= (int)$c['id'] ?>"
                     data-label="<?= e($c['name_sq']) ?>" role="option">
                  <span class="emoji"><?= e($emoji) ?></span>
                  <span><?= e($c['name_sq']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="search-field search-btn-wrap">
          <label>&nbsp;</label>
          <button type="submit" class="btn btn-primary btn-search">🔍 Gjej mjeshtrin</button>
        </div>
      </form>
    </div>
  </section>

  <!-- CATEGORIES -->
  <section id="popular-categories" class="categories-section">
    <div class="container">
      <h2 class="section-title">Kategoritë më të kërkuara</h2>
      <p class="section-subtitle">Zgjedh kategorinë dhe gjej profesionistin e duhur.</p>
      <div class="category-grid-premium">
        <?php foreach (array_slice($categories, 0, 8) as $c):
          $icon = getCategoryEmoji($c);
        ?>
          <a href="index.php?category=<?= (int)$c['id'] ?>#artisans" class="category-card-premium">
            <span class="category-icon-premium"><?= $icon ?></span>
            <span class="category-name-premium"><?= e($c['name_sq']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ARTISANS -->
  <section id="artisans" class="section-artisans">
    <div class="container">
      <h2 class="section-title">Mjeshtrit e gjetur <span class="count-badge"><?= count($artisans) ?></span></h2>
      <p class="section-subtitle">Zbulo profesionistët që ofrojnë shërbime në qytetin tënd.</p>

      <?php if ($hasActiveSearch): ?>
        <?php if (!empty($artisans)): ?>
          <div class="search-feedback search-feedback-found" role="status" aria-live="polite">
            <span class="search-feedback-icon" aria-hidden="true">&#9989;</span>
            <span><?= count($artisans) === 1 ? 'U gjet 1 mjesht&euml;r' : 'U gjet&euml;n ' . count($artisans) . ' rezultate' ?> q&euml; p&euml;rputhen me k&euml;rkimin.</span>
          </div>
        <?php else: ?>
          <div class="search-feedback search-feedback-empty" role="status" aria-live="polite">
            <span class="search-feedback-icon" aria-hidden="true">&#128533;</span>
            <span>Nuk u gjet asnj&euml; shpallje q&euml; p&euml;rputhet me k&euml;rkimin. Provo nj&euml; fjal&euml; ose filt&euml;r tjet&euml;r.</span>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if (empty($artisans)): ?>
        <div class="empty-state">
          <div class="empty-icon">🔎</div>
          <h3>Nuk u gjet asnjë mjeshtër</h3>
          <p>Provo filtra të tjerë ose shiko të gjithë mjeshtrit e publikuar.</p>
          <a href="index.php#artisans" class="btn btn-primary">Shiko të gjithë mjeshtrit</a>
        </div>
      <?php else: ?>
        <div class="grid" id="artisansGrid">
          <?php foreach ($artisans as $index => $a):
            $isNew = !empty($a['created_at']) && strtotime($a['created_at']) > strtotime('-7 days');
            $catEmoji = !empty($a['category_emoji']) ? $a['category_emoji'] : getCategoryEmoji(['name_sq' => $a['category_name'] ?? '']);
          ?>
            <article class="artisan-card"
                     id="card-<?= (int)$a['id'] ?>"
                     data-id="<?= (int)$a['id'] ?>"
                     data-href="post.php?id=<?= (int)$a['id'] ?>"
                     data-lat="<?= $a['lat'] ?? '' ?>"
                     data-lng="<?= $a['lng'] ?? '' ?>"
                     data-title="<?= e($a['title'] ?: $a['profession_title']) ?>"
                     data-company="<?= e($a['company_name'] ?? '') ?>"
                     data-category="<?= e($a['category_name'] ?? '') ?>"
                     data-city="<?= e($a['city_name'] ?? '') ?>"
                     data-price="<?= !empty($a['price_from']) ? number_format((float)$a['price_from'], 0) . '+ RSD' : '' ?>"
                     data-phone="<?= e($a['phone'] ?? '') ?>"
                     data-photo="<?= !empty($a['photo']) ? 'uploads/' . e($a['photo']) : (!empty($a['logo']) ? 'uploads/' . e($a['logo']) : '') ?>"
                     tabindex="0" role="link"
                     aria-label="Shiko detajet për <?= e($a['title'] ?: $a['profession_title']) ?>"
                     style="--delay: <?= $index * 0.06 ?>s">

              <?php if ($isNew): ?><span class="badge-new">I RI</span><?php endif; ?>

              <div class="card-media">
                <?php if (!empty($a['photo'])): ?>
                  <img src="uploads/<?= e($a['photo']) ?>" alt="<?= e($a['title'] ?: $a['profession_title']) ?>" class="photo" loading="lazy">
                <?php elseif (!empty($a['logo'])): ?>
                  <img src="uploads/<?= e($a['logo']) ?>" alt="<?= e($a['title'] ?: $a['profession_title']) ?>" class="photo-logo" loading="lazy">
                <?php else: ?>
                  <div class="no-photo" aria-hidden="true">🔧</div>
                <?php endif; ?>
                <?php if (!empty($a['photo_count']) && $a['photo_count'] > 1): ?>
                  <span class="photo-count-badge">📸 <?= (int)$a['photo_count'] ?></span>
                <?php endif; ?>
              </div>

              <div class="body">
                <?php if (!empty($a['company_name'])): ?>
                  <p class="company"><?= e($a['company_name']) ?></p>
                <?php endif; ?>
                <h3><?= e($a['title'] ?: $a['profession_title']) ?></h3>

                <p class="meta"><span aria-hidden="true">👤</span> <?= e(trim($a['first_name'] . ' ' . $a['last_name'])) ?></p>
                <?php if (!empty($a['category_name'])): ?>
                  <p class="meta"><span aria-hidden="true"><?= e($catEmoji) ?></span> <?= e($a['category_name']) ?></p>
                <?php endif; ?>
                <?php if (!empty($a['city_name'])): ?>
                  <p class="meta"><span aria-hidden="true">📍</span> <?= e($a['city_name']) ?></p>
                <?php endif; ?>
                <?php if (!empty($a['country'])): ?>
                  <p class="meta"><span aria-hidden="true">🌍</span> <?= e($a['country']) ?></p>
                <?php endif; ?>

                <p class="distance-badge-card" style="display:none">📏 <span class="distance-value">—</span></p>

                <?php if (!empty($a['price_from'])): ?>
                  <p class="price"><?= number_format((float)$a['price_from'], 0) ?>+ RSD</p>
                <?php endif; ?>
                <?php if (!empty($a['description'])): ?>
                  <p class="desc"><?= e($a['description']) ?></p>
                <?php endif; ?>

                <div class="actions">
                  <span class="btn btn-sm card-cta">👁️ Shiko detajet</span>
                  <?php if (!empty($a['phone'])): ?>
                    <a href="tel:<?= e($a['phone']) ?>" class="btn btn-primary btn-sm btn-call"
                       onclick="event.stopPropagation(); trackEvent(<?= (int)$a['id'] ?>, 'call');"
                       aria-label="Telefono <?= e($a['first_name']) ?>">📞</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- MAP -->
  <section class="map-section">
    <div class="container">
      <div class="map-header">
        <div>
          <h2 class="section-title" style="text-align:left; margin-bottom:6px">🗺️ Mjeshtrit pranë teje</h2>
          <p class="section-subtitle" style="text-align:left; margin-bottom:0">Kliko "Gjej lokacionin tim" për të parë mjeshtrit më të afërt</p>
        </div>
        <div class="map-controls">
          <button type="button" id="locateBtn" class="btn btn-primary">📍 Gjej lokacionin tim</button>
          <button type="button" id="resetBtn" class="btn">🔄 Të gjithë</button>
        </div>
      </div>
      <div class="map-wrapper">
        <div id="map" class="map-container"></div>
        <div class="map-legend">
          <div class="legend-item"><span class="legend-dot legend-dot-gold"></span><span>Mjeshtër</span></div>
          <div class="legend-item"><span class="legend-dot legend-dot-blue"></span><span>Ti</span></div>
        </div>
      </div>
      <div id="distanceInfo" class="distance-info" style="display:none">
        <span class="distance-badge">📍 Lokacioni yt u gjet</span>
        <span id="distanceText"></span>
      </div>
    </div>
  </section>

</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h4>ThirrMjeshtrin</h4>
            <p>Një thirrje, një mjeshtër!</p>
            <p style="margin-top:8px; font-size:13px; opacity:.8">Platforma më e thjeshtë për të gjetur mjeshtër në qytetin tënd.</p>
        </div>
        <div>
            <h4>Navigim</h4>
            <a href="welcome.php">Ballina</a>
            <a href="#popular-categories">Kategoritë</a>
            <a href="#artisans">Gjej mjeshtrin</a>
            <a href="#how">Si funksionon</a>
            <a href="#for-artisans">Për mjeshtrit</a>
        </div>
        <div>
            <h4>Qytetet</h4>
            <p>Bujanoc · Preshevë · Medvegjë · Vranjë</p>
        </div>
        <div>
            <h4>Kontakt</h4>
            <a href="login.php">Kyçu</a>
            <a href="register.php">Regjistrohu</a>
            <a href="#artisans">Gjej mjeshtër</a>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>© <?= date('Y') ?> ThirrMjeshtrin. Të gjitha të drejtat e rezervuara.</p>
            <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank" rel="noopener">NeexCodee</a></p>
        </div>
    </div>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/index.js?v=2"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/animation.js"></script>

</body>
</html>
