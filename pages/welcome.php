<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();

$q         = trim($_GET['q'] ?? '');
$category  = (int)($_GET['category'] ?? 0);
$city      = (int)($_GET['city'] ?? 0);
$minRating = (float)($_GET['min_rating'] ?? 0);

$cityCoords = [
    'bujanoc' => ['lat' => 42.4597, 'lng' => 21.7139],
    'presheve' => ['lat' => 42.3078, 'lng' => 21.6478],
    'medvegje' => ['lat' => 42.84306, 'lng' => 21.58333],
    'vranje' => ['lat' => 42.5514, 'lng' => 21.9003],
];

if (!function_exists('getCategoryEmoji')) {
    function getCategoryEmoji(array $c): string
    {
        if (!empty($c['emoji'])) return (string)$c['emoji'];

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
        return ($icon !== '' && isset($iconMap[$icon])) ? $iconMap[$icon] : '🛠️';
    }
}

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
if ($minRating > 0) {
    $sql .= " AND a.rating_avg >= ? AND a.rating_count > 0";
    $params[] = $minRating;
}

$sql .= " ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artisans = $stmt->fetchAll();
$hasActiveSearch = $q !== '' || $category > 0 || $city > 0 || $minRating > 0;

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
$totalListings   = $totalArtisans;

$cityCounts = [];
foreach ($cities as $c) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM artisan_profiles WHERE is_available = 1 AND city_id = ?");
    $stmt->execute([$c['id']]);
    $cityCounts[(int)$c['id']] = (int)$stmt->fetchColumn();
}
?>
<!doctype html>
<html lang="sq" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ThirrMjeshtrin — Një thirrje, një mjeshtër!</title>

    <meta name="description" content="Gjej mjeshtrin e duhur në Bujanoc, Preshevë, Medvegjë dhe Vranjë. Elektricist, hidraulik, mekanik — kontakto direkt!">
    <meta property="og:title" content="ThirrMjeshtrin — Një thirrje, një mjeshtër!">
    <meta property="og:description" content="Platforma më e thjeshtë për të gjetur mjeshtër në qytetin tënd.">
    <meta property="og:image" content="assets/logo/logobioweb.png">
    <meta property="og:type" content="website">

    <script>
        document.documentElement.classList.remove('no-js');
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
    <link rel="stylesheet" href="assets/css/animations.css?v=1.0">
    <link rel="stylesheet" href="assets/css/welcome.css?v=2">
    <link rel="stylesheet" href="assets/css/hero-promo.css?v=2">
    <link rel="stylesheet" href="assets/css/reviews.css">
    <link rel="stylesheet" href="assets/css/chatbot.css">
</head>
<body>

<div id="splash-screen" class="splash-screen">
    <div class="splash-content">
        <div class="splash-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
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

<script>
(function () {
    var splashShown = sessionStorage.getItem('splashShown');
    var splash = document.getElementById('splash-screen');
    if (!splash) return;
    if (splashShown === 'true') {
        splash.style.display = 'none';
        document.body.classList.remove('splash-active');
    } else {
        document.body.classList.add('splash-active');
        setTimeout(function () {
            splash.classList.add('splash-hide');
            setTimeout(function () {
                splash.style.display = 'none';
                document.body.classList.remove('splash-active');
            }, 600);
            sessionStorage.setItem('splashShown', 'true');
        }, 2200);
    }
})();
</script>

<header class="site-header">
    <div class="container header-inner">
        <a href="welcome.php" class="logo" aria-label="ThirrMjeshtrin — Ballina">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
            <span class="logo-tagline">Një thirrje, një mjeshtër!</span>
        </a>

        <button class="menu-toggle" id="menuToggle" aria-label="Menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav id="mainNav" class="main-nav">
            <a href="#hero">Ballina</a>
            <a href="#categories">Kategoritë</a>
            <a href="#artisans">Gjej mjeshtrin</a>
            <a href="#how">Si funksionon</a>
            <a href="#for-artisans">Për mjeshtrit</a>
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

    <?php if (!empty($_SESSION['publication_success'])): ?>
        <div class="container">
            <div class="alert alert-success">✅ Publikimi u krye me sukses! Biznesi yt tani shfaqet te klientët.</div>
        </div>
        <?php unset($_SESSION['publication_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="container">
            <div class="alert alert-error"><?= e($_SESSION['error']) ?></div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if ($user && $user['role'] === 'client'): ?>
        <div class="container">
            <div class="alert alert-info">ℹ️ Je i kyçur si klient. Për të publikuar punë, kërko verifikimin si mjeshtër te <a href="behu_mjeshtër.php" style="font-weight:700;text-decoration:underline;">Bëhu mjeshtër</a>.</div>
        </div>
    <?php endif; ?>

    <section class="hero-premium" id="hero">
        <div class="container hero-grid">
            <div class="hero-content">
                <span class="hero-eyebrow">🔧 Platforma #1 për mjeshtrit</span>
                <h1>Gjej <span class="grad">mjeshtrin e duhur</span> për çdo punë!</h1>
                <p class="lead">
                    Elektricistë, hidraulikë, mekanikë, marangozë dhe shumë profesionistë të tjerë.
                    Gjej shërbimin që të nevojitet dhe kontakto mjeshtrin direkt.
                </p>
                <div class="hero-cta">
                    <a href="#artisans" class="btn btn-primary btn-lg">🔍 Gjej mjeshtrin</a>
                    <a href="behu_mjeshtër.php" class="btn btn-lg btn-ghost">📋 Publiko shërbimin</a>
                </div>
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
                    <div class="custom-select welcome-category-select" id="categoryDropdown">
                        <input type="hidden" name="category" id="category-input" value="<?= $category > 0 ? (int)$category : '' ?>">
                        <button type="button" class="custom-select-trigger" aria-haspopup="listbox" aria-expanded="false">
                            <span class="selected-label">
                                <?php
                                $selectedCategoryLabel = "T\u{00eb} gjitha kategorit\u{00eb}";
                                foreach ($categories as $categoryOption) {
                                    if ((int)$categoryOption['id'] === $category) {
                                        $selectedCategoryLabel = getCategoryEmoji($categoryOption) . ' ' . $categoryOption['name_sq'];
                                        break;
                                    }
                                }
                                echo e($selectedCategoryLabel);
                                ?>
                            </span>
                            <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="custom-select-menu" role="listbox" aria-label="Kategorit&euml;">
                            <input type="search" class="custom-select-search" aria-label="K&euml;rko kategori" placeholder="Shkruaj emrin e kategoris&euml;..." autocomplete="off">
                            <div class="custom-select-option <?= $category === 0 ? 'selected' : '' ?>" data-value="" data-label="T&euml; gjitha kategorit&euml;" role="option">
                                <span class="emoji">&#128193;</span><span>T&euml; gjitha kategorit&euml;</span>
                            </div>
                            <?php foreach ($categories as $c): $catEmoji = getCategoryEmoji($c); ?>
                                <div class="custom-select-option <?= $category === (int)$c['id'] ? 'selected' : '' ?>" data-value="<?= (int)$c['id'] ?>" data-label="<?= e($c['name_sq']) ?>" role="option">
                                    <span class="emoji"><?= e($catEmoji) ?></span><span><?= e($c['name_sq']) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="custom-select-no-results" hidden>Nuk u gjet kategori. Provo nj&euml; fjal&euml; tjet&euml;r.</div>
                        </div>
                    </div>
                </div>
                <div class="search-field">
                    <label for="rating-select">Vlerësimi</label>
                    <select id="rating-select" name="min_rating">
                        <option value="0">Të gjitha</option>
                        <option value="4" <?= $minRating === 4.0 ? 'selected' : '' ?>>⭐ 4+ yje</option>
                        <option value="4.5" <?= $minRating === 4.5 ? 'selected' : '' ?>>⭐ 4.5+ yje</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">Kërko tani</button>
            </form>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <div class="stats-grid-premium">
                <div class="stat-card-premium reveal" style="--delay:0.05s"><span class="stat-icon-premium">👷</span><strong><?= $totalArtisans ?></strong><span>Mjeshtër aktivë</span></div>
                <div class="stat-card-premium reveal" style="--delay:0.15s"><span class="stat-icon-premium">📍</span><strong><?= $totalCities ?></strong><span>Qytete të mbuluara</span></div>
                <div class="stat-card-premium reveal" style="--delay:0.25s"><span class="stat-icon-premium">🛠️</span><strong><?= $totalCategories ?></strong><span>Kategori shërbimesh</span></div>
                <div class="stat-card-premium reveal" style="--delay:0.35s"><span class="stat-icon-premium">📋</span><strong><?= $totalListings ?></strong><span>Shpallje të publikuara</span></div>
            </div>
        </div>
    </section>

    <section id="categories" class="categories-section">
        <div class="container">
            <h2 class="section-title">Çfarë shërbimi të nevojitet?</h2>
            <p class="section-subtitle">Zgjedh kategorinë dhe gjej profesionistin e duhur.</p>
            <div class="category-grid-premium">
                <?php $ci = 0; foreach (array_slice($categories, 0, 12) as $c):
                    $icon = getCategoryEmoji($c);
                    $ci++;
                ?>
                    <a href="welcome.php?category=<?= (int)$c['id'] ?>#artisans" class="category-card-premium reveal" style="--delay:<?= $ci * 0.05 ?>s">
                        <span class="category-icon-premium"><?= $icon ?></span>
                        <span class="category-name-premium"><?= e($c['name_sq']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="artisans" class="section-artisans">
        <div class="container">
            <h2 class="section-title">Mjeshtrit më të fundit</h2>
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
                    <a href="welcome.php#artisans" class="btn btn-primary">Shiko të gjithë mjeshtrit</a>
                </div>
            <?php else: ?>
                <div class="grid" id="artisansGrid">
                    <?php foreach ($artisans as $index => $a):
                        $isNew = !empty($a['created_at']) && strtotime($a['created_at']) > strtotime('-7 days');
                        $catEmoji = !empty($a['category_emoji']) ? $a['category_emoji'] : getCategoryEmoji(['name_sq' => $a['category_name'] ?? '']);
                    ?>
                        <article class="artisan-card reveal"
                                 id="card-<?= (int)$a['id'] ?>"
                                 data-id="<?= (int)$a['id'] ?>"
                                 data-href="post2.php?id=<?= (int)$a['id'] ?>"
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

                                <?php if (!empty($a['rating_count']) && $a['rating_count'] > 0): ?>
                                    <div class="rating-summary">
                                        <span class="stars">
                                            <?php
                                            $avg = (float)$a['rating_avg'];
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= round($avg)) echo '<span class="star filled">★</span>';
                                                elseif ($i - 0.5 <= $avg) echo '<span class="star half">★</span>';
                                                else echo '<span class="star">★</span>';
                                            }
                                            ?>
                                        </span>
                                        <span class="rating-number"><?= number_format($avg, 1) ?></span>
                                        <span class="rating-count">(<?= (int)$a['rating_count'] ?>)</span>
                                    </div>
                                    <?php if ($a['rating_avg'] >= 4.5 && $a['rating_count'] >= 5): ?>
                                        <span class="badge-top-rated">🏆 Top Rated</span>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <p class="meta"><span aria-hidden="true">👤</span> <?= e(trim($a['first_name'] . ' ' . $a['last_name'])) ?></p>
                                <?php if (!empty($a['category_name'])): ?>
                                    <p class="meta"><span aria-hidden="true"><?= e($catEmoji) ?></span> <?= e($a['category_name']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($a['city_name'])): ?>
                                    <p class="meta"><span aria-hidden="true">📍</span> <?= e($a['city_name']) ?></p>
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

    <section id="how" class="how-section">
        <div class="container">
            <h2>Si funksionon ThirrMjeshtrin?</h2>
            <p class="subtitle">Tri hapa të thjeshtë për të gjetur mjeshtrin e duhur</p>
            <div class="steps">
                <div class="step reveal" style="--delay:0.05s"><div class="step-num">01</div><h3>Zgjedh shërbimin</h3><p>Gjej kategorinë që të nevojitet.</p></div>
                <div class="step reveal" style="--delay:0.2s"><div class="step-num">02</div><h3>Gjej mjeshtrin</h3><p>Shiko profesionistët dhe fotografitë e punëve të tyre.</p></div>
                <div class="step reveal" style="--delay:0.35s"><div class="step-num">03</div><h3>Kontakto direkt</h3><p>Telefono ose shkruaji mjeshtrit dhe cakto shërbimin.</p></div>
            </div>
        </div>
    </section>

    <section class="locations-section">
        <div class="container">
            <h2 class="section-title">Gjej mjeshtra pranë teje</h2>
            <p class="section-subtitle">Zgjidh qytetin dhe shiko profesionistët aty</p>
            <div class="locations-grid">
                <?php $ci2 = 0; foreach ($cities as $c): $ci2++; ?>
                    <a href="welcome.php?city=<?= (int)$c['id'] ?>#artisans" class="location-card reveal" style="--delay:<?= $ci2 * 0.1 ?>s">
                        <span class="location-icon">📍</span>
                        <div>
                            <strong><?= e($c['name_sq']) ?></strong>
                            <span><?= $cityCounts[(int)$c['id']] ?? 0 ?> mjeshtër aktivë</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="for-artisans" class="cta-artisan reveal">
        <div class="container">
            <h2>Je mjeshtër profesionist?</h2>
            <p>Prezanto punët e tua, publiko fotografi të shërbimeve dhe gjej klientë të rinj për biznesin tënd.</p>
            <ul class="cta-benefits">
                <li>✅ Publiko shërbimet e tua</li>
                <li>✅ Ngarko deri në 10 fotografi për shpallje</li>
                <li>✅ Merr kontakte nga klientët</li>
                <li>✅ Prezanto biznesin tënd</li>
                <li>✅ Menaxho shpalljet nga dashboard-i</li>
            </ul>
            <p>Vetëm mjeshtrit me firmë të verifikuar mund të publikojnë shërbime.</p>
            <a href="behu_mjeshtër.php" class="btn btn-lg btn-primary">Bëhu pjesë e ThirrMjeshtrin</a>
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
            <a href="#categories">Kategoritë</a>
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

<script>
(function () {
    'use strict';

    window.addEventListener('themechange', function () {
        if (window.__leafletMap) {
            setTimeout(function () { window.__leafletMap.invalidateSize(); }, 250);
        }
    });

    // ===== MOBILE MENU =====
    var menuToggle = document.getElementById('menuToggle');
    var mainNav = document.getElementById('mainNav');
    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', function () {
            var open = mainNav.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        mainNav.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () {
                mainNav.classList.remove('open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // ===== SMOOTH SCROLL =====
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var id = a.getAttribute('href');
            if (id.length > 1) {
                var target = document.querySelector(id);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });

    // ===== SCROLL REVEAL (IntersectionObserver) =====
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll(
            '.reveal, .hero-content, .category-card-premium, .stat-card-premium, ' +
            '.location-card, .step, .artisan-card, .cta-artisan, .search-box-premium'
        ).forEach(function (el) {
            io.observe(el);
        });
    }

    // ===== CARD CLICK =====
    document.querySelectorAll('.artisan-card').forEach(function (card) {
        var go = function () { if (card.dataset.href) window.location.href = card.dataset.href; };
        card.addEventListener('click', function (e) {
            if (e.target.closest('a.btn-call')) return;
            go();
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); }
        });
    });

    // ===== TRACK EVENT =====
    window.trackEvent = function (artisanId, eventType) {
        try {
            fetch('event_track.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'artisan_id=' + encodeURIComponent(artisanId) + '&event_type=' + encodeURIComponent(eventType)
            }).catch(function () {});
        } catch (e) {}
    };

    // ===== MAP =====
    if (typeof L === 'undefined') return;
    var mapEl = document.getElementById('map');
    if (!mapEl) return;

    var defaultCenter = [42.4597, 21.7139];
    var map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView(defaultCenter, 10);
    window.__leafletMap = map;

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    function refreshMapSize() {
        setTimeout(function () { if (map) map.invalidateSize(); }, 250);
    }
    var themeObserver = new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            if (m.attributeName === 'class' || m.attributeName === 'data-theme') {
                refreshMapSize();
            }
        });
    });
    themeObserver.observe(document.documentElement, { attributes: true });
    if (document.body) themeObserver.observe(document.body, { attributes: true });

    var goldIcon = L.divIcon({
        className: 'custom-marker-gold',
        html: '<div class="marker-pin"><span class="marker-icon">🔧</span></div>',
        iconSize: [44, 56], iconAnchor: [22, 56], popupAnchor: [0, -56]
    });
    var userIcon = L.divIcon({
        className: 'custom-marker-user',
        html: '<div class="user-pulse-marker"></div>',
        iconSize: [24, 24], iconAnchor: [12, 12], popupAnchor: [0, -12]
    });

    var artisanData = [];
    document.querySelectorAll('.artisan-card').forEach(function (card) {
        var lat = parseFloat(card.dataset.lat);
        var lng = parseFloat(card.dataset.lng);
        if (isNaN(lat) || isNaN(lng)) return;

        var data = {
            id: card.dataset.id, card: card, lat: lat, lng: lng,
            title: card.dataset.title, company: card.dataset.company,
            category: card.dataset.category, city: card.dataset.city,
            price: card.dataset.price, phone: card.dataset.phone,
            photo: card.dataset.photo, href: card.dataset.href
        };

        var popupHtml =
            '<div class="map-popup">' +
                (data.photo ? '<div class="popup-image"><img src="' + data.photo + '" alt="' + data.title + '"></div>'
                            : '<div class="popup-image popup-no-photo">🔧</div>') +
                '<div class="popup-body">' +
                    (data.company ? '<p class="popup-company">' + data.company + '</p>' : '') +
                    '<h4 class="popup-title">' + data.title + '</h4>' +
                    (data.category ? '<p class="popup-meta">🛠️ ' + data.category + '</p>' : '') +
                    (data.city ? '<p class="popup-meta">📍 ' + data.city + '</p>' : '') +
                    (data.price ? '<p class="popup-price">' + data.price + '</p>' : '') +
                    '<div class="popup-actions">' +
                        '<a href="' + data.href + '" class="popup-btn popup-btn-primary">👁️ Shiko detajet</a>' +
                        (data.phone ? '<a href="tel:' + data.phone + '" class="popup-btn popup-btn-call">📞</a>' : '') +
                    '</div>' +
                '</div>' +
            '</div>';

        var marker = L.marker([lat, lng], { icon: goldIcon, riseOnHover: true })
            .addTo(map)
            .bindPopup(popupHtml, { maxWidth: 280, className: 'gold-popup', closeButton: true });

        marker.on('click', function () {
            setTimeout(function () {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                card.classList.add('highlight-card');
                setTimeout(function () { card.classList.remove('highlight-card'); }, 2000);
            }, 300);
        });

        data.marker = marker;
        artisanData.push(data);
    });

    if (artisanData.length > 0) {
        var group = L.featureGroup(artisanData.map(function (d) { return d.marker; }));
        map.fitBounds(group.getBounds().pad(0.2));
    } else {
        map.setView(defaultCenter, 11);
        var infoPopup =
            '<div class="map-popup">' +
                '<div class="popup-body">' +
                    '<h4 class="popup-title">Nuk ka mjeshtër në filtrin aktual</h4>' +
                    '<p class="popup-meta">Provo një kategori tjetër ose shiko të gjithë mjeshtrit.</p>' +
                    '<div class="popup-actions">' +
                        '<a href="welcome.php#artisans" class="popup-btn popup-btn-primary">🔄 Shiko të gjithë</a>' +
                    '</div>' +
                '</div>' +
            '</div>';
        L.popup({ maxWidth: 260, className: 'gold-popup', closeButton: true })
            .setLatLng(defaultCenter)
            .setContent(infoPopup)
            .openOn(map);
    }

    // ===== GEOLOCATION =====
    var locateBtn = document.getElementById('locateBtn');
    var resetBtn = document.getElementById('resetBtn');
    var distanceInfo = document.getElementById('distanceInfo');
    var distanceText = document.getElementById('distanceText');
    var userMarker = null;

    function calculateDistance(lat1, lng1, lat2, lng2) {
        var R = 6371;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLng = (lng2 - lng1) * Math.PI / 180;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }
    function formatDistance(km) {
        if (km < 1) return Math.round(km * 1000) + ' m';
        return km.toFixed(1) + ' km';
    }

    if (locateBtn) {
        locateBtn.addEventListener('click', function () {
            if (!navigator.geolocation) { alert('Shfletuesi yt nuk mbështet geolokacionin.'); return; }
            locateBtn.textContent = '⏳ Duke kërkuar...';
            locateBtn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    var userLat = position.coords.latitude;
                    var userLng = position.coords.longitude;

                    if (userMarker) map.removeLayer(userMarker);
                    userMarker = L.marker([userLat, userLng], { icon: userIcon })
                        .addTo(map).bindPopup('<strong>📍 Ti je këtu</strong>').openPopup();

                    artisanData.forEach(function (item) {
                        var dist = calculateDistance(userLat, userLng, item.lat, item.lng);
                        item.distance = dist;

                        var distEl = item.card.querySelector('.distance-badge-card');
                        var valEl = item.card.querySelector('.distance-value');
                        if (distEl && valEl) {
                            distEl.style.display = 'inline-flex';
                            valEl.textContent = formatDistance(dist);
                        }
                    });

                    artisanData.sort(function (a, b) { return a.distance - b.distance; });
                    var grid = document.getElementById('artisansGrid');
                    if (grid) artisanData.forEach(function (item) { grid.appendChild(item.card); });

                    var allPoints = [[userLat, userLng]].concat(artisanData.map(function (d) { return [d.lat, d.lng]; }));
                    if (allPoints.length > 1) map.fitBounds(L.latLngBounds(allPoints).pad(0.2));
                    else map.setView([userLat, userLng], 12);

                    distanceInfo.style.display = 'flex';
                    if (artisanData.length > 0) {
                        distanceText.textContent = 'Mjeshtri më i afërt është ' + formatDistance(artisanData[0].distance) + ' larg teje.';
                    } else {
                        distanceText.textContent = 'Nuk ka mjeshtër të publikuar momentalisht.';
                    }

                    locateBtn.textContent = '📍 Lokacioni u gjet';
                    locateBtn.disabled = false;
                },
                function () {
                    alert('Nuk mundëm të gjenim lokacionin. Kontrollo lejet e shfletuesit.');
                    locateBtn.textContent = '📍 Gjej lokacionin tim';
                    locateBtn.disabled = false;
                }
            );
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
            document.querySelectorAll('.distance-badge-card').forEach(function (el) { el.style.display = 'none'; });
            if (distanceInfo) distanceInfo.style.display = 'none';

            var grid = document.getElementById('artisansGrid');
            if (grid) document.querySelectorAll('.artisan-card').forEach(function (card) { grid.appendChild(card); });

            if (artisanData.length > 0) {
                var group = L.featureGroup(artisanData.map(function (d) { return d.marker; }));
                map.fitBounds(group.getBounds().pad(0.2));
            } else {
                map.setView(defaultCenter, 10);
            }

            locateBtn.textContent = '📍 Gjej lokacionin tim';
            locateBtn.disabled = false;
        });
    }
})();
</script>

<script src="assets/js/theme.js"></script>
<script src="assets/js/categories-dropdown.js?v=2"></script>
<script src="assets/js/chatbot.js"></script>
<script src="assets/js/animation.js"></script>

</body>
</html>
