<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/listing_delete.php';

$user = currentUser();
if (!$user) { header('Location: login.php'); exit; }

if ($user['role'] !== 'artisan') {
    $_SESSION['error'] = 'Vetëm llogaritë e mjeshtërve mund të publikojnë punë.';
    header('Location: welcome.php');
    exit;
}

if ($user['status'] !== 'active') {
    $_SESSION['error'] = 'Llogaria jote nuk është aktive. Kontakto administratorin.';
    header('Location: welcome.php');
    exit;
}

$error = '';
$isSettingsOpen = isset($_GET['settings']);

// ============ CILËSIMET NGA DASHBOARD-I ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_dashboard_settings') {
    requireValidCsrfToken();
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($firstName === '' || $lastName === '' || $email === '') {
        $error = 'Emri, mbiemri dhe emaili janë të detyrueshme.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Shkruaj një email të vlefshëm.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $error = 'Ky email përdoret nga një llogari tjetër.';
        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $error = 'Fjalëkalimi i ri dhe konfirmimi nuk përputhen.';
        } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
            $error = 'Fjalëkalimi i ri duhet të ketë të paktën 6 karaktere.';
        } elseif ($newPassword !== '' && !password_verify($currentPassword, $user['password_hash'])) {
            $error = 'Fjalëkalimi aktual është i pasaktë.';
        } else {
            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET first_name=?, last_name=?, email=?, phone=?, password_hash=? WHERE id=?');
                $stmt->execute([$firstName, $lastName, $email, $phone, password_hash($newPassword, PASSWORD_BCRYPT), $user['id']]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=?');
                $stmt->execute([$firstName, $lastName, $email, $phone, $user['id']]);
            }
            $_SESSION['dashboard_settings_success'] = true;
            header('Location: dashboard.php?settings=1');
            exit;
        }
    }
}

// ============ FUNKSIONI PËR IKONAT E KATEGORIVE ============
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

// ============ RUAJTJA E PUBLIKIMIT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $company_name = trim($_POST['company_name'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $whatsapp     = trim($_POST['whatsapp'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $city_id      = (int)($_POST['city_id'] ?? 0);
    $country      = 'Serbia';
    $price_from   = ($_POST['price_from'] ?? '') !== '' ? (float)$_POST['price_from'] : null;
    $id           = (int)($_POST['id'] ?? 0);

    if ($title === '' || $description === '' || $phone === '' || $category_id === 0 || $city_id === 0) {
        $error = 'Plotëso të gjitha fushat e detyrueshme.';
    } else {
        $logoName = null;
        if (!is_dir('uploads')) mkdir('uploads', 0775, true);

        if (!empty($_FILES['logo']['tmp_name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $imageInfo = @getimagesize($_FILES['logo']['tmp_name']);
            $mime = $imageInfo['mime'] ?? '';
            $imageExtensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
                'image/avif' => 'avif',
                'image/bmp' => 'bmp',
            ];
            if (isset($imageExtensions[$mime]) && $_FILES['logo']['size'] <= 20 * 1024 * 1024) {
                $ext = $imageExtensions[$mime];
                $logoName = 'logo_' . $user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                move_uploaded_file($_FILES['logo']['tmp_name'], 'uploads/' . $logoName);
            }
        }

        if ($id > 0) {
            $sql = "UPDATE artisan_profiles SET company_name=?, title=?, category_id=?, city_id=?, country=?, description=?, phone=?, whatsapp=?, address=?, price_from=?";
            $params = [$company_name, $title, $category_id, $city_id, $country, $description, $phone, $whatsapp, $address, $price_from];
            if ($logoName) { $sql .= ", logo=?"; $params[] = $logoName; }
            $sql .= " WHERE id=? AND user_id=?";
            $params[] = $id;
            $params[] = $user['id'];
            $pdo->prepare($sql)->execute($params);
        } else {
            $slug = 'mjeshtri-' . $user['id'] . '-' . time() . '-' . bin2hex(random_bytes(3));
            $stmt = $pdo->prepare(
                "INSERT INTO artisan_profiles
                (user_id, slug, profession_title, company_name, title, category_id, city_id, country,
                 description, phone, whatsapp, address, price_from, logo, is_available)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([
                $user['id'], $slug, $title, $company_name, $title,
                $category_id, $city_id, $country, $description, $phone, $whatsapp, $address,
                $price_from, $logoName
            ]);
            $id = (int)$pdo->lastInsertId();
        }

        // RUAJTJA E FOTOVE NGA photos[]
        if (!empty($_FILES['photos']['tmp_name']) && is_array($_FILES['photos']['tmp_name'])) {
            $imageExtensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
                'image/avif' => 'avif',
                'image/bmp' => 'bmp',
            ];
            $maxPhotos = 10;

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM listing_images WHERE listing_id = ?");
            $stmt->execute([$id]);
            $existingPhotos = (int)$stmt->fetchColumn();

            $uploadedCount = 0;
            $firstNewIsPrimary = ($existingPhotos === 0 && empty($_POST['existing_primary']));

            foreach ($_FILES['photos']['tmp_name'] as $key => $tmpName) {
                if (($existingPhotos + $uploadedCount) >= $maxPhotos) break;
                if ($_FILES['photos']['error'][$key] !== UPLOAD_ERR_OK) continue;
                // Validate the actual image content, not the user-supplied filename.
                // Large phone photos are accepted up to the server's 50MB request limit.
                if ($_FILES['photos']['size'][$key] > 40 * 1024 * 1024) continue;
                $imageInfo = @getimagesize($tmpName);
                $mime = $imageInfo['mime'] ?? '';
                if (!isset($imageExtensions[$mime])) continue;
                $ext = $imageExtensions[$mime];

                $photoName = 'work_' . $user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (move_uploaded_file($tmpName, 'uploads/' . $photoName)) {
                    $isPrimary = ($firstNewIsPrimary && $uploadedCount === 0) ? 1 : 0;
                    $sortOrder = $existingPhotos + $uploadedCount;

                    $pdo->prepare("INSERT INTO listing_images (listing_id, image_path, is_primary, sort_order) VALUES (?, ?, ?, ?)")
                        ->execute([$id, $photoName, $isPrimary, $sortOrder]);

                    if ($isPrimary) {
                        $pdo->prepare("UPDATE artisan_profiles SET photo = ? WHERE id = ?")
                            ->execute([$photoName, $id]);
                    }
                    $uploadedCount++;
                }
            }
        }

        $_SESSION['publication_success'] = true;
        header('Location: dashboard.php');
        exit;
    }
}

// ============ FSHI FOTON / LOGON ============
if (isset($_GET['delete_image'])) {
    $imgId = (int)$_GET['delete_image'];
    $type  = $_GET['type'] ?? 'listing';
    $listingId = (int)($_GET['listing'] ?? 0);

    if ($type === 'logo') {
        $stmt = $pdo->prepare("SELECT logo, photo FROM artisan_profiles WHERE id = ? AND user_id = ?");
        $stmt->execute([$listingId, $user['id']]);
        $row = $stmt->fetch();
        if ($row && !empty($row['logo'])) {
            $pdo->prepare("UPDATE artisan_profiles SET logo = NULL WHERE id = ?")->execute([$listingId]);
            if ($row['logo'] !== ($row['photo'] ?? null)) {
                @unlink(__DIR__ . '/../uploads/' . basename($row['logo']));
            }
        }
    } elseif ($type === 'photo') {
        $stmt = $pdo->prepare("SELECT photo, logo FROM artisan_profiles WHERE id = ? AND user_id = ?");
        $stmt->execute([$listingId, $user['id']]);
        $row = $stmt->fetch();
        if ($row && !empty($row['photo'])) {
            $pdo->prepare("DELETE FROM listing_images WHERE listing_id = ? AND image_path = ?")
                ->execute([$listingId, $row['photo']]);
            $pdo->prepare("UPDATE listing_images SET is_primary = 0 WHERE listing_id = ?")->execute([$listingId]);
            $stmt = $pdo->prepare("SELECT id, image_path FROM listing_images WHERE listing_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
            $stmt->execute([$listingId]);
            $next = $stmt->fetch();
            if ($next) {
                $pdo->prepare("UPDATE listing_images SET is_primary = 1 WHERE id = ?")->execute([$next['id']]);
                $pdo->prepare("UPDATE artisan_profiles SET photo = ? WHERE id = ?")->execute([$next['image_path'], $listingId]);
            } else {
                $pdo->prepare("UPDATE artisan_profiles SET photo = NULL WHERE id = ?")->execute([$listingId]);
            }
            if ($row['photo'] !== ($row['logo'] ?? null)) {
                @unlink(__DIR__ . '/../uploads/' . basename($row['photo']));
            }
        }
    } else {
        $stmt = $pdo->prepare(
            "SELECT li.* FROM listing_images li
             JOIN artisan_profiles a ON a.id = li.listing_id
             WHERE li.id = ? AND a.user_id = ?"
        );
        $stmt->execute([$imgId, $user['id']]);
        $img = $stmt->fetch();

        if ($img) {
            $pdo->prepare("DELETE FROM listing_images WHERE id = ?")->execute([$imgId]);
            @unlink('uploads/' . $img['image_path']);

            if (!empty($img['is_primary'])) {
                $stmt = $pdo->prepare("SELECT id, image_path FROM listing_images WHERE listing_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
                $stmt->execute([$img['listing_id']]);
                $next = $stmt->fetch();
                if ($next) {
                    $pdo->prepare("UPDATE listing_images SET is_primary = 1 WHERE id = ?")->execute([$next['id']]);
                    $pdo->prepare("UPDATE artisan_profiles SET photo = ? WHERE id = ?")->execute([$next['image_path'], $img['listing_id']]);
                } else {
                    $pdo->prepare("UPDATE artisan_profiles SET photo = NULL WHERE id = ?")->execute([$img['listing_id']]);
                }
            }
        }
    }

    $_SESSION['delete_success'] = true;
    header('Location: dashboard.php?edit=' . $listingId);
    exit;
}

// ============ FSHI PUBLIKIMIN ============
if (isset($_GET['delete'])) {
    $deletedFiles = deleteArtisanListing($pdo, (int)$_GET['delete'], (int)$user['id']);
    if ($deletedFiles === null) {
        $_SESSION['error'] = 'Publikimi nuk u gjet.';
    } else {
        $_SESSION['delete_success'] = true;
    }
    header('Location: dashboard.php');
    exit;
}

// ============ TË DHËNAT ============
$stmt = $pdo->prepare(
    "SELECT a.*, c.name_sq AS category_name, ci.name_sq AS city_name
     FROM artisan_profiles a
     LEFT JOIN categories c ON c.id = a.category_id
     LEFT JOIN cities ci ON ci.id = a.city_id
     WHERE a.user_id = ?
     ORDER BY a.created_at DESC"
);
$stmt->execute([$user['id']]);
$myList = $stmt->fetchAll();

$edit = null;
$editImages = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM artisan_profiles WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['edit'], $user['id']]);
    $edit = $stmt->fetch();

    if ($edit) {
        $stmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY sort_order ASC, id ASC");
        $stmt->execute([$edit['id']]);
        $editImages = $stmt->fetchAll();
    }
}

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();

$totalListings = count($myList);
$availableCount = 0;
$categoriesCovered = [];
foreach ($myList as $item) {
    if (!empty($item['is_available'])) $availableCount++;
    if (!empty($item['category_name'])) $categoriesCovered[$item['category_id']] = true;
}
$categoryCount = count($categoriesCovered);

$totalRating = 0;
$totalReviews = 0;
foreach ($myList as $item) {
    $totalRating += (float)($item['rating_avg'] ?? 0) * (int)($item['rating_count'] ?? 0);
    $totalReviews += (int)($item['rating_count'] ?? 0);
}
$avgRatingOverall = $totalReviews > 0 ? round($totalRating / $totalReviews, 1) : 0;

$profileFields = 6;
$profileFilled = 0;
if (!empty($myList[0]['company_name'] ?? '')) $profileFilled++;
if (!empty($myList[0]['logo'] ?? '')) $profileFilled++;
if (!empty($myList[0]['photo'] ?? '')) $profileFilled++;
if (!empty($myList[0]['price_from'] ?? '')) $profileFilled++;
if (!empty($myList[0]['address'] ?? '')) $profileFilled++;
if (!empty($myList[0]['description'] ?? '')) $profileFilled++;
$profileProgress = round(($profileFilled / $profileFields) * 100);

$myIds = array_column($myList, 'id');
$totalViews = 0; $totalCalls = 0; $totalMap = 0;

if (!empty($myIds)) {
    $in = implode(',', array_fill(0, count($myIds), '?'));
    $stmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN event_type = 'view' THEN 1 ELSE 0 END) AS views,
            SUM(CASE WHEN event_type = 'call' THEN 1 ELSE 0 END) AS calls,
            SUM(CASE WHEN event_type = 'map' THEN 1 ELSE 0 END) AS maps
        FROM artisan_events WHERE artisan_id IN ($in)
    ");
    $stmt->execute($myIds);
    $agg = $stmt->fetch();
    $totalViews = (int)($agg['views'] ?? 0);
    $totalCalls = (int)($agg['calls'] ?? 0);
    $totalMap   = (int)($agg['maps'] ?? 0);
}

$chartLabels = []; $chartViews = []; $chartCalls = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($day));
    $chartViews[$day] = 0;
    $chartCalls[$day] = 0;
}
if (!empty($myIds)) {
    $in = implode(',', array_fill(0, count($myIds), '?'));
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) AS day, event_type, COUNT(*) AS cnt
        FROM artisan_events
        WHERE artisan_id IN ($in) AND created_at >= (CURDATE() - INTERVAL 6 DAY)
        GROUP BY DATE(created_at), event_type
    ");
    $stmt->execute($myIds);
    foreach ($stmt->fetchAll() as $row) {
        $day = $row['day'];
        if (!isset($chartViews[$day])) continue;
        if ($row['event_type'] === 'view') $chartViews[$day] = (int)$row['cnt'];
        if ($row['event_type'] === 'call') $chartCalls[$day] = (int)$row['cnt'];
    }
}
$chartViewsData = array_values($chartViews);
$chartCallsData = array_values($chartCalls);

$isFormOpen = ($edit || isset($_GET['new']));
$settingsUserStmt = $pdo->prepare('SELECT first_name, last_name, email, phone FROM users WHERE id = ?');
$settingsUserStmt->execute([$user['id']]);
$settingsUser = $settingsUserStmt->fetch() ?: $user;

// Kategoria e zgjedhur për formën
$selectedCategoryId = $edit ? (int)$edit['category_id'] : 0;
$selectedCategoryLabel = 'Zgjidh kategorinë';
$selectedCategoryEmoji = '📂';
foreach ($categories as $c) {
    if ((int)$c['id'] === $selectedCategoryId) {
        $selectedCategoryEmoji = getCategoryEmoji($c);
        $selectedCategoryLabel = $c['name_sq'];
        break;
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Paneli im — ThirrMjeshtrin</title>
  <script>
    (function () {
      var theme = localStorage.getItem('theme') || 'light';
      if (theme === 'dark') document.documentElement.classList.add('dark');
    })();
  </script>
  <link rel="stylesheet" href="assets/css/dashboard.css?v=12">
  <link rel="stylesheet" href="assets/css/theme.css">
  <link rel="stylesheet" href="assets/css/reviews.css">
  <link rel="stylesheet" href="assets/css/analytics.css">
  <link rel="stylesheet" href="assets/css/chatbot.css">
  <link rel="stylesheet" href="assets/css/publish.css?v=11">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<div id="splash-screen" class="splash-screen">
  <div class="splash-content">
    <div class="splash-logo">
      <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
      <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
    </div>
    <p class="splash-tagline">Paneli i Mjeshtrit</p>
    <div class="splash-loader"><div class="splash-dot"></div><div class="splash-dot"></div><div class="splash-dot"></div></div>
    <div class="splash-bar"><div class="splash-bar-fill"></div></div>
  </div>
</div>

<header>
  <div class="container header-inner">
    <a href="index.php" class="logo">
      <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo" onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
      <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
    </a>
    <nav>
      <a href="index.php">🏠 Home</a>
      <a href="dashboard.php?settings=1"<?= $isSettingsOpen ? ' aria-current="page"' : '' ?>>⚙️ Cilësimet</a>
      <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
      <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
        <span class="theme-icon">🌙</span>
      </button>
    </nav>
  </div>
</header>

<main class="container">
  <section class="page-header">
    <div>
      <h1><?= $isSettingsOpen ? 'Cilësimet e llogarisë' : ($isFormOpen ? ($edit ? 'Përditëso publikimin' : 'Publiko punë të re') : 'Paneli im i mjeshtrit') ?></h1>
      <p><?= $isSettingsOpen ? 'Përditëso të dhënat, fjalëkalimin dhe pamjen e panelit.' : ($isFormOpen ? 'Plotëso informacionin dhe ruaj ndryshimet.' : 'Menaxho publikimet e tua — çdo gjë në një vend.') ?></p>
    </div>
    <?php if (!$isFormOpen && !$isSettingsOpen): ?>
      <a href="dashboard.php?new=1" class="btn btn-primary btn-lg btn-pulse">➕ Publiko punë të re</a>
    <?php else: ?>
      <a href="dashboard.php" class="btn btn-lg">← Kthehu te paneli</a>
    <?php endif; ?>
  </section>

  <?php if (!empty($_SESSION['publication_success'])): ?>
    <div class="alert alert-success toast" data-toast="Publikimi u ruajt me sukses!">✅ Publikimi u ruajt me sukses!</div>
    <?php unset($_SESSION['publication_success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['delete_success'])): ?>
    <div class="alert alert-success toast" data-toast="U fshi me sukses!">🗑️ U fshi me sukses!</div>
    <?php unset($_SESSION['delete_success']); ?>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($isSettingsOpen): ?>
  <section class="form-card dashboard-settings-card reveal is-visible">
    <div class="form-card-header">
      <span class="settings-panel-kicker">LLOGARIA JOTE</span>
      <h2>⚙️ Cilësimet e llogarisë</h2>
      <p>Mbaji të dhënat e kontaktit të sakta dhe siguroje llogarinë.</p>
    </div>

    <?php if (!empty($_SESSION['dashboard_settings_success'])): ?>
      <div class="alert alert-success">✅ Cilësimet u ruajtën me sukses.</div>
      <?php unset($_SESSION['dashboard_settings_success']); ?>
    <?php endif; ?>

    <form method="post" class="dashboard-settings-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="save_dashboard_settings">
      <div class="form-section">
        <h3>👤 Të dhënat personale</h3>
        <div class="form-grid">
          <div class="form-field"><label for="settings-first-name">Emri *</label><input id="settings-first-name" type="text" name="first_name" required maxlength="80" value="<?= e($settingsUser['first_name'] ?? '') ?>"></div>
          <div class="form-field"><label for="settings-last-name">Mbiemri *</label><input id="settings-last-name" type="text" name="last_name" required maxlength="80" value="<?= e($settingsUser['last_name'] ?? '') ?>"></div>
          <div class="form-field"><label for="settings-email">Email *</label><input id="settings-email" type="email" name="email" required value="<?= e($settingsUser['email'] ?? '') ?>"></div>
          <div class="form-field"><label for="settings-phone">Telefoni</label><input id="settings-phone" type="tel" name="phone" value="<?= e($settingsUser['phone'] ?? '') ?>"></div>
        </div>
      </div>

      <div class="form-section">
        <h3>🔐 Ndrysho fjalëkalimin</h3>
        <p class="field-hint settings-password-hint">Lëri bosh këto fusha nëse nuk dëshiron ta ndryshosh fjalëkalimin.</p>
        <div class="form-grid">
          <div class="form-field form-field-full"><label for="settings-current-password">Fjalëkalimi aktual</label><input id="settings-current-password" type="password" name="current_password" autocomplete="current-password"></div>
          <div class="form-field"><label for="settings-new-password">Fjalëkalimi i ri</label><input id="settings-new-password" type="password" name="new_password" minlength="6" autocomplete="new-password" placeholder="Të paktën 6 karaktere"></div>
          <div class="form-field"><label for="settings-confirm-password">Konfirmo fjalëkalimin</label><input id="settings-confirm-password" type="password" name="confirm_password" minlength="6" autocomplete="new-password" placeholder="Shkruaje përsëri"></div>
        </div>
      </div>

      <div class="dashboard-theme-control">
        <span class="dashboard-settings-icon" aria-hidden="true">☀️</span>
        <div><strong>Pamja e dashboard-it</strong><small>Zgjidh temën që preferon në këtë pajisje.</small></div>
        <div class="dashboard-theme-actions"><button type="button" class="btn btn-sm" onclick="ThirrTheme.set('light')">☀️ Ditë</button><button type="button" class="btn btn-sm" onclick="ThirrTheme.set('dark')">🌙 Natë</button></div>
      </div>
      <div class="form-actions dashboard-settings-actions">
        <button type="submit" class="btn btn-primary btn-lg">💾 Ruaj cilësimet</button>
        <a href="dashboard.php" class="btn btn-lg">Kthehu te dashboard-i</a>
      </div>
    </form>
    <a class="dashboard-advanced-settings" href="settings.php">Cilësime të avancuara të llogarisë <span aria-hidden="true">→</span></a>
  </section>
  <?php elseif (!$isFormOpen): ?>
  <!-- ================= PAMJA KRYESORE (DASHBOARD) ================= -->
  <div class="dash-stack">
    <section class="profile-hero reveal">
      <div class="profile-avatar">
        <?php if (!empty($myList[0]['photo'])): ?>
          <img src="uploads/<?= e($myList[0]['photo']) ?>" alt="Avatar">
        <?php elseif (!empty($myList[0]['logo'])): ?>
          <img src="uploads/<?= e($myList[0]['logo']) ?>" alt="Avatar">
        <?php else: ?>
          <span><?= e(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1)) ?></span>
        <?php endif; ?>
      </div>
      <div class="profile-info">
        <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <p class="profile-role">👷 Mjeshtër aktiv</p>
        <p class="profile-email">📧 <?= e($user['email']) ?></p>
        <?php if (!empty($user['phone'])): ?>
          <p class="profile-phone">📞 <?= e($user['phone']) ?></p>
        <?php endif; ?>
      </div>
      <div class="profile-badge-status"><span class="status-pill">✅ Aktiv</span></div>
    </section>

    <section class="stats-grid">
      <div class="stat-card reveal" style="--delay: 0.05s"><div class="stat-icon">📋</div><div class="stat-info"><p class="stat-label">Publikime totale</p><p class="stat-value"><?= $totalListings ?></p></div></div>
      <div class="stat-card reveal" style="--delay: 0.1s"><div class="stat-icon">✅</div><div class="stat-info"><p class="stat-label">Aktive</p><p class="stat-value"><?= $availableCount ?></p></div></div>
      <div class="stat-card reveal" style="--delay: 0.15s"><div class="stat-icon">🛠️</div><div class="stat-info"><p class="stat-label">Kategori</p><p class="stat-value"><?= $categoryCount ?></p></div></div>
      <div class="stat-card reveal" style="--delay: 0.2s"><div class="stat-icon">⭐</div><div class="stat-info"><p class="stat-label">Vlerësimi</p><p class="stat-value stat-status"><?= $totalReviews > 0 ? number_format($avgRatingOverall, 1) . ' ⭐' : '—' ?></p></div></div>
    </section>

    <?php if ($totalListings > 0): ?>
    <section class="profile-progress-card reveal" style="--delay: 0.22s">
      <div class="progress-header"><h3>📈 Plotësimi i profilit tënd</h3><span class="progress-percent"><?= $profileProgress ?>%</span></div>
      <div class="progress-bar"><div class="progress-bar-fill" style="width: <?= $profileProgress ?>%"></div></div>
      <p class="progress-hint"><?php if ($profileProgress < 100): ?>Plotëso profilin tënd për t'u shfaqur më mirë te klientët.<?php else: ?>🎉 Profili yt është 100% i plotë!<?php endif; ?></p>
    </section>
    <?php endif; ?>

    <section class="analytics-card reveal" style="--delay: 0.28s">
      <div class="analytics-header"><div><h2>📊 Statistika e vizitave</h2><p>7 ditët e fundit</p></div></div>
      <div class="analytics-stats">
        <div class="analytics-stat"><div class="stat-icon">👁️</div><div class="stat-value"><?= $totalViews ?></div><div class="stat-label">Shikime</div></div>
        <div class="analytics-stat"><div class="stat-icon">📞</div><div class="stat-value"><?= $totalCalls ?></div><div class="stat-label">Klikime telefoni</div></div>
        <div class="analytics-stat"><div class="stat-icon">🗺️</div><div class="stat-value"><?= $totalMap ?></div><div class="stat-label">Klikime harte</div></div>
      </div>
      <div class="analytics-chart-wrap"><canvas id="analyticsChart"></canvas></div>
    </section>
  </div>
  <?php else: ?>
  <!-- ================= FORMA (FULL WIDTH / 2 KOLONA) ================= -->
  <section class="form-card publish-wizard reveal">
    <div class="publish-intro">
      <div class="publish-intro-copy">
        <span class="publish-kicker">SHFAQ PUNËN TËNDE</span>
        <h2><?= $edit ? 'Përditëso publikimin' : 'Krijo publikimin tënd' ?></h2>
        <p>Plotëso detajet, shto fotografi dhe ndihmo klientët të të gjejnë më lehtë.</p>
      </div>
      <div class="publish-intro-mark" aria-hidden="true">✦</div>
    </div>
    <nav class="publish-steps" aria-label="Hapat e publikimit">
      <span class="publish-step is-current"><b>01</b><span>Profili</span></span>
      <span class="publish-step"><b>02</b><span>Fotografitë</span></span>
      <span class="publish-step"><b>03</b><span>Lokacioni & kontakti</span></span>
      <span class="publish-step"><b>04</b><span>Përshkrimi</span></span>
    </nav>
    <div class="wizard-layout">

      <div class="wizard-main">
        <form method="post" enctype="multipart/form-data" id="publishForm">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">

          <div class="form-section">
            <h3>🏢 Informacioni i firmës</h3>
            <div class="form-grid">
              <div class="form-field"><label>Emri i firmës (opsional)</label><input type="text" name="company_name" value="<?= e($edit['company_name'] ?? '') ?>"></div>
              <div class="form-field"><label>Titulli i shërbimit *</label><input type="text" name="title" required value="<?= e($edit['title'] ?? '') ?>"></div>
              <div class="form-field form-field-full">
                <label>Logo e firmës (opsionale, deri në 20MB)</label>
                <div class="file-input-wrapper">
                  <input type="file" name="logo" id="logo-input" accept="image/*" class="file-input" onchange="updateFileName(this)">
                  <label for="logo-input" class="file-input-label"><span class="file-input-icon">📁</span><span class="file-input-text">Zgjidh skedarin</span></label>
                  <span class="file-input-name" id="logo-name">Asnjë skedar i zgjedhur</span>
                </div>
                <?php if (!empty($edit['logo'])): ?>
                  <div class="media-thumb" style="margin-top:12px;">
                    <img src="uploads/<?= e($edit['logo']) ?>" alt="Logo">
                    <a href="dashboard.php?delete_image=0&type=logo&listing=<?= (int)$edit['id'] ?>" onclick="return confirm('Fshi logon?')" class="thumb-x" title="Fshi">×</a>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="form-section">
            <h3>📸 Fotografitë e punës</h3>
            <p class="field-hint" style="margin-bottom:12px">Publiko fotografi të punëve të tua.</p>
            <span class="photo-counter" id="photoCounter">0 / 10 foto</span>
            <div class="photo-dropzone" id="photoDropzone">
              <span class="photo-dropzone-icon">📷</span>
              <h3>Ngarko fotografi</h3>
              <p>Tërhiq fotot këtu ose kliko (deri në 10 foto; fotografitë e mëdha zvogëlohen automatikisht)</p>
              <label for="photoInput" class="photo-dropzone-btn">📁 Zgjidh fotografi</label>
              <input type="file" id="photoInput" name="photos[]" accept="image/*" multiple>
              <input type="hidden" id="photoInputHidden" name="photo_count" value="0">
            </div>
            <div class="photo-grid" id="photoGrid"></div>

            <?php if (!empty($editImages)): ?>
              <div class="existing-photos">
                <h4>📸 Fotot ekzistuese <span class="count-badge"><?= count($editImages) ?></span></h4>
                <div class="existing-photos-grid">
                  <?php foreach ($editImages as $img): ?>
                    <div class="media-thumb">
                      <img src="uploads/<?= e($img['image_path']) ?>" alt="Foto">
                      <?php if (!empty($img['is_primary'])): ?>
                        <span class="thumb-badge">★ Kryesore</span>
                      <?php endif; ?>
                      <a href="dashboard.php?delete_image=<?= (int)$img['id'] ?>&type=listing&listing=<?= (int)$edit['id'] ?>" onclick="return confirm('Fshi këtë foto?')" class="thumb-x" title="Fshi">×</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (!empty($edit['photo'])): ?>
              <div class="existing-photos" style="margin-top:18px;">
                <h4>📌 Foto kryesore aktuale</h4>
                <div class="media-thumb">
                  <img src="uploads/<?= e($edit['photo']) ?>" alt="Foto kryesore">
                  <a href="dashboard.php?delete_image=0&type=photo&listing=<?= (int)$edit['id'] ?>" onclick="return confirm('Fshi foton kryesore?')" class="thumb-x" title="Fshi">×</a>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <div class="form-section">
            <h3>📂 Kategoria & Lokacioni</h3>
            <div class="form-grid">
              <div class="form-field">
                <label>Kategoria *</label>
                <div class="custom-select" id="categoryDropdown">
                  <input type="hidden" name="category_id" id="category_id" value="<?= $selectedCategoryId ?: '' ?>">

                  <button type="button" class="custom-select-trigger" aria-haspopup="listbox">
                    <span class="selected-label">
                      <?= e($selectedCategoryEmoji . ' ' . $selectedCategoryLabel) ?>
                    </span>
                  </button>

                  <div class="custom-select-menu" role="listbox" aria-label="Kategoritë e shërbimeve">
                    <input type="search" class="custom-select-search" aria-label="Kërko kategori" placeholder="🔍 Shkruaj p.sh. elektricist, internet..." autocomplete="off">

                    <div class="custom-select-option <?= $selectedCategoryId === 0 ? 'selected' : '' ?>"
                         data-value="" data-label="Zgjidh kategorinë" role="option">
                      <span class="emoji">📂</span>
                      <span>Zgjidh kategorinë</span>
                    </div>

                    <?php foreach ($categories as $c):
                      $catEmoji = getCategoryEmoji($c);
                    ?>
                      <div class="custom-select-option <?= $selectedCategoryId === (int)$c['id'] ? 'selected' : '' ?>"
                           data-value="<?= (int)$c['id'] ?>"
                           data-label="<?= e($c['name_sq']) ?>" role="option">
                        <span class="emoji"><?= e($catEmoji) ?></span>
                        <span><?= e($c['name_sq']) ?></span>
                      </div>
                    <?php endforeach; ?>
                    <div class="custom-select-no-results" hidden>Nuk u gjet kategori. Provo një fjalë tjetër.</div>
                  </div>
                </div>
                <p class="category-search-hint">Zgjidh kategorinë që përshkruan më mirë shërbimin tënd. Mund të kërkosh me emër.</p>
              </div>

              <div class="form-field">
                <label>Shteti *</label>
                <input type="text" name="country" value="Serbia" readonly style="background:var(--gold-soft); cursor:not-allowed; font-weight:700; color:var(--gold-dark);">
              </div>

              <div class="form-field">
                <label>Qyteti *</label>
                <select name="city_id" required>
                  <option value="">Zgjidh qytetin</option>
                  <?php foreach ($cities as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $edit && (int)$edit['city_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field"><label>Adresa / Zona (opsionale)</label><input type="text" name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
            </div>
          </div>

          <div class="form-section">
            <h3>📞 Kontakti</h3>
            <div class="form-grid">
              <div class="form-field"><label>Numri i telefonit *</label><input type="tel" name="phone" required value="<?= e($edit['phone'] ?? $user['phone'] ?? '') ?>"></div>
              <div class="form-field"><label>WhatsApp (opsionale)</label><input type="tel" name="whatsapp" value="<?= e($edit['whatsapp'] ?? $edit['phone'] ?? $user['phone'] ?? '') ?>"></div>
            </div>
          </div>

          <div class="form-section">
            <h3>📝 Përshkrimi i shërbimeve</h3>
            <div class="form-grid">
              <div class="form-field form-field-full"><label>Përshkrimi i plotë *</label><textarea name="description" rows="5" required><?= e($edit['description'] ?? '') ?></textarea></div>
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-lg" id="previewBtn">👁️ Paraqitja paraprake</button>
            <button type="submit" class="btn btn-primary btn-lg"><?= $edit ? '💾 Përditëso publikimin' : '🚀 Publiko tani' ?></button>
            <a href="dashboard.php" class="btn btn-lg">Anulo</a>
          </div>
        </form>
      </div>

      <aside class="wizard-aside">
        <div class="aside-card">
          <h3>💡 Këshilla të shpejta</h3>
          <ul class="aside-list">
            <li><strong>Titull i qartë</strong> — P.sh. "Elektricist me 10 vjet përvojë" tërheq më shumë klientë.</li>
            <li><strong>Foto cilësore</strong> — Fotot e punëve reale rrisin besimin.</li>
            <li><strong>Përshkrim i detajuar</strong> — Shpjego shërbimet dhe zonën ku punon.</li>
            <li><strong>Çmimi orientues</strong> — Ndihmon klientët të kuptojnë buxhetin.</li>
          </ul>
        </div>
        <div class="aside-card aside-progress">
          <h3>📈 Profili yt</h3>
          <div class="progress-bar"><div class="progress-bar-fill" style="width: <?= $profileProgress ?>%"></div></div>
          <p class="progress-hint"><?= $profileProgress ?>% i plotë</p>
        </div>
      </aside>

    </div>
  </section>
  <?php endif; ?>

  <?php if (!$isSettingsOpen): ?>
  <!-- LISTA E PUBLIKIMEVE -->
  <section class="listings-section">
    <div class="listings-header">
      <h2 class="section-title">Publikimet e mia <span class="count-badge"><?= $totalListings ?></span></h2>
      <?php if ($totalListings > 0): ?>
        <div class="listings-search"><input type="text" id="listingSearch" placeholder="🔍 Kërko në publikimet e mia..."></div>
      <?php endif; ?>
    </div>

    <?php if (empty($myList)): ?>
      <div class="empty-state reveal"><div class="empty-icon">📭</div><h3>Nuk ke publikuar ende asgjë</h3><p>Kliko "➕ Publiko punë të re" për të filluar.</p></div>
    <?php else: ?>
      <div class="grid listing-grid" id="listingsGrid">
        <?php foreach ($myList as $index => $a): ?>
          <?php
            $isNew = !empty($a['created_at']) && strtotime($a['created_at']) > strtotime('-7 days');
            $listingTitle = mb_strtolower(($a['title'] ?: $a['profession_title']) . ' ' . ($a['company_name'] ?? '') . ' ' . ($a['category_name'] ?? ''));
          ?>
          <article class="artisan-card reveal" data-title="<?= e($listingTitle) ?>" style="--delay: <?= $index * 0.06 ?>s">
            <?php if ($isNew): ?><span class="badge-new">I RI</span><?php endif; ?>
            <div class="card-media">
              <?php if (!empty($a['photo'])): ?>
                <img src="uploads/<?= e($a['photo']) ?>" alt="<?= e($a['title']) ?>" class="photo">
              <?php elseif (!empty($a['logo'])): ?>
                <img src="uploads/<?= e($a['logo']) ?>" alt="<?= e($a['title']) ?>" class="photo-logo">
              <?php else: ?>
                <div class="no-photo">🔧</div>
              <?php endif; ?>
            </div>
            <div class="body">
              <?php if (!empty($a['company_name'])): ?><p class="company"><?= e($a['company_name']) ?></p><?php endif; ?>
              <h3><?= e($a['title'] ?: $a['profession_title']) ?></h3>
              <div class="meta-chips">
                <?php if ($a['category_name']): ?><span class="chip">🛠️ <?= e($a['category_name']) ?></span><?php endif; ?>
                <?php if ($a['city_name']): ?><span class="chip">📍 <?= e($a['city_name']) ?></span><?php endif; ?>
              </div>
              <p class="meta"><span>📞</span> <?= e($a['phone'] ?? '—') ?></p>
              <?php if (!empty($a['price_from'])): ?><p class="price"><?= number_format((float)$a['price_from'], 0) ?>+ RSD</p><?php endif; ?>
              <div class="actions">
                <a href="dashboard.php?edit=<?= $a['id'] ?>" class="btn btn-sm btn-edit">✏️ Edito</a>
                <a href="dashboard.php?delete=<?= $a['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Fshi publikimin?')">🗑️ Fshi</a>
              </div>
              <div class="card-quick-actions">
                <a href="post.php?id=<?= (int)$a['id'] ?>" target="_blank" class="quick-btn" title="Shiko publikun">👁️</a>
                <button type="button" class="quick-btn" title="Kopjo linkun" onclick="copyLink('<?= e((isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/post.php?id=' . (int)$a['id']) ?>')">🔗</button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div id="noResults" class="empty-state" style="display: none; margin-top: 24px;"><div class="empty-icon">🔎</div><h3>Asnjë rezultat</h3><p>Provo një fjalë tjetër kyçe.</p></div>
    <?php endif; ?>
  </section>

  <?php if (!$isFormOpen && !empty($myList)): ?>
  <section class="activity-card reveal">
    <h3>📋 Aktiviteti i fundit</h3>
    <ul class="activity-list">
      <?php foreach (array_slice($myList, 0, 5) as $item): ?>
        <li><span class="activity-icon">🆕</span><div class="activity-info"><strong><?= e($item['title'] ?: $item['profession_title']) ?></strong><span>Publikuar më <?= date('d M Y', strtotime($item['created_at'])) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <?php endif; ?>
</main>

<footer>
  <div class="container">
    © <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!
    <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank">NeexCodee</a></p>
  </div>
</footer>

<div class="preview-modal" id="previewModal">
  <div class="preview-content">
    <button type="button" class="preview-close" id="previewClose" aria-label="Mbyll">×</button>
    <div class="preview-header"><h2>👁️ Paraqitja paraprake</h2><p>Kështu do ta shohin klientët shpalljen tënde</p></div>
    <div class="preview-card">
      <div class="preview-media"><img id="previewMainImage" src="" alt="Foto kryesore"></div>
      <div class="preview-gallery" id="previewGallery"></div>
      <div class="preview-body">
        <p class="preview-company" id="previewCompany"></p>
        <h3 id="previewTitle">Titulli i shërbimit</h3>
        <div class="preview-meta">
          <span>🛠️ <span id="previewCategory">Kategoria</span></span>
          <span>📍 <span id="previewCity">Qyteti</span></span>
          <span>🌍 <span id="previewCountry">Serbia</span></span>
          <span>📞 <span id="previewPhone">060 123 456</span></span>
        </div>
        <p class="preview-price" id="previewPrice"></p>
        <p class="preview-desc" id="previewDesc"></p>
        <div class="preview-actions"><a href="#" class="btn btn-primary">📞 Telefono</a><a href="#" class="btn">💬 WhatsApp</a></div>
      </div>
    </div>
  </div>
</div>

<div id="toast-container"></div>

<script>
// ===== SPLASH SCREEN =====
(function () {
  var splashShown = sessionStorage.getItem('dashboardSplashShown');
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
      sessionStorage.setItem('dashboardSplashShown', 'true');
    }, 1500);
  }
})();

// ===== REVEAL ANIMATION =====
(function () {
  const els = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) {
    els.forEach(el => el.classList.add('is-visible'));
    return;
  }
  const io = new IntersectionObserver((entries) => {
    entries.forEach(en => {
      if (en.isIntersecting) {
        en.target.classList.add('is-visible');
        io.unobserve(en.target);
      }
    });
  }, { threshold: 0.12 });
  els.forEach(el => io.observe(el));
})();

// ===== SEARCH NË LISTIMET =====
const searchInput = document.getElementById('listingSearch');
if (searchInput) {
  searchInput.addEventListener('input', function () {
    const query = this.value.toLowerCase().trim();
    const cards = document.querySelectorAll('#listingsGrid .artisan-card');
    let visible = 0;
    cards.forEach(function (card) {
      const title = card.dataset.title || '';
      const matches = title.includes(query);
      card.style.display = matches ? '' : 'none';
      if (matches) visible++;
    });
    const noResults = document.getElementById('noResults');
    if (noResults) noResults.style.display = (visible === 0 && query !== '') ? 'block' : 'none';
  });
}

// ===== COPY LINK =====
function copyLink(url) {
  if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { showToast('🔗 Linku u kopjua!'); });
}

// ===== TOAST =====
function showToast(message) {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = 'toast-notification';
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(function () { toast.classList.add('show'); }, 50);
  setTimeout(function () {
    toast.classList.remove('show');
    setTimeout(function () { toast.remove(); }, 400);
  }, 3000);
}

document.querySelectorAll('.toast').forEach(function (el) {
  const msg = el.dataset.toast || el.textContent;
  setTimeout(function () { showToast(msg); }, 400);
  el.remove();
});

// ===== FILE NAME UPDATE =====
function updateFileName(input) {
  const nameSpan = input.parentElement.querySelector('.file-input-name');
  const labelText = input.parentElement.querySelector('.file-input-text');
  if (input.files && input.files.length > 0) {
    nameSpan.textContent = input.files[0].name;
    nameSpan.classList.add('has-file');
    labelText.textContent = 'Ndrysho skedarin';
  } else {
    nameSpan.textContent = 'Asnjë skedar i zgjedhur';
    nameSpan.classList.remove('has-file');
    labelText.textContent = 'Zgjidh skedarin';
  }
}

// ===== CUSTOM CATEGORY DROPDOWN =====
(function initCategoryDropdown() {
  var dropdown = document.getElementById('categoryDropdown');
  if (!dropdown) return;

  var trigger = dropdown.querySelector('.custom-select-trigger');
  var menu = dropdown.querySelector('.custom-select-menu');
  var hiddenInput = dropdown.querySelector('input[name="category_id"]');
  var labelSpan = trigger.querySelector('.selected-label');
  var options = dropdown.querySelectorAll('.custom-select-option');
  var searchInput = dropdown.querySelector('.custom-select-search');
  var noResults = dropdown.querySelector('.custom-select-no-results');

  // Keep clicks inside the dropdown from reaching the outside-click closer.
  dropdown.addEventListener('click', function (e) { e.stopPropagation(); });

  trigger.addEventListener('click', function (e) {
    e.stopPropagation();
    document.querySelectorAll('.custom-select.open').forEach(function (d) {
      if (d !== dropdown) d.classList.remove('open');
    });
    dropdown.classList.toggle('open');
    if (searchInput && dropdown.classList.contains('open')) {
      menu.scrollTop = 0;
      searchInput.focus();
    }
  });

  options.forEach(function (opt) {
    opt.addEventListener('click', function () {
      var val = opt.dataset.value;
      var label = opt.dataset.label;
      var emojiEl = opt.querySelector('.emoji');
      var emoji = emojiEl ? emojiEl.textContent : '';

      hiddenInput.value = val;
      labelSpan.textContent = (emoji ? emoji + ' ' : '') + label;

      if (searchInput) searchInput.value = '';
      options.forEach(function (option) { option.style.display = 'flex'; });
      if (noResults) noResults.hidden = true;

      options.forEach(function (o) { o.classList.remove('selected'); });
      opt.classList.add('selected');
      dropdown.classList.remove('open');
    });
  });

  if (searchInput) {
    searchInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') e.preventDefault();
      if (e.key === 'Escape') {
        e.preventDefault();
        dropdown.classList.remove('open');
        trigger.focus();
      }
    });
    searchInput.addEventListener('input', function () {
      var q = this.value.toLowerCase().trim();
      var visible = 0;
      options.forEach(function (opt) {
        var matches = opt.textContent.toLowerCase().includes(q);
        opt.style.display = matches ? 'flex' : 'none';
        if (matches && opt.dataset.value) visible++;
      });
      if (noResults) noResults.hidden = !q || visible > 0;
    });
  }

  document.addEventListener('click', function () {
    document.querySelectorAll('.custom-select.open').forEach(function (d) { d.classList.remove('open'); });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.custom-select.open').forEach(function (d) { d.classList.remove('open'); });
    }
  });
})();

// ===== VALIDIM KATEGORIA PARA SUBMIT =====
var publishForm = document.getElementById('publishForm');
if (publishForm) {
  publishForm.addEventListener('submit', function (e) {
    var catInput = document.getElementById('category_id');
    if (catInput && !catInput.value) {
      e.preventDefault();
      showToast('⚠️ Zgjidh kategorinë para se të publikosh.');
      document.getElementById('categoryDropdown').classList.add('open');
      document.getElementById('categoryDropdown').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
}

<?php if (!$isFormOpen): ?>
// ===== CHART.JS =====
(function () {
  var ctx = document.getElementById('analyticsChart');
  if (!ctx) return;
  var isDark = document.documentElement.classList.contains('dark');
  var textColor = isDark ? '#A8A093' : '#666054';
  var gridColor = isDark ? 'rgba(224, 174, 59, 0.15)' : 'rgba(184, 134, 11, 0.12)';
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [
        { label: '👁️ Shikime', data: <?= json_encode($chartViewsData) ?>, borderColor: '#B8860B', backgroundColor: 'rgba(184, 134, 11, 0.15)', tension: 0.4, fill: true, pointRadius: 4 },
        { label: '📞 Klikime telefoni', data: <?= json_encode($chartCallsData) ?>, borderColor: '#2563EB', backgroundColor: 'rgba(37, 99, 235, 0.15)', tension: 0.4, fill: true, pointRadius: 4 }
      ]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { x: { grid: { display: false }, ticks: { color: textColor } }, y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } } } }
  });
})();
<?php endif; ?>
</script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/chatbot.js"></script>
<script src="assets/js/publish.js?v=20261231"></script>
</body>
</html>
