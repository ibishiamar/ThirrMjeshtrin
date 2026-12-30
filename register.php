<?php
require 'config.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $wantsArtisan = !empty($_POST['wants_artisan']);

    $company_name = trim($_POST['company_name'] ?? '');
    $company_id   = trim($_POST['company_id'] ?? '');
    $city_id      = (int)($_POST['city_id'] ?? 0);
    $category_id  = (int)($_POST['category_id'] ?? 0);

    if ($first === '' || $last === '' || $email === '' || $pass === '') {
        $error = 'Plotëso të gjitha fushat e detyrueshme.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email i pavlefshëm.';
    } elseif (strlen($pass) < 6) {
        $error = 'Fjalëkalimi duhet të paktën 6 karaktere.';
    } elseif ($wantsArtisan && $company_name === '') {
        $error = 'Plotëso emrin e firmës.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Ky email është regjistruar tashmë.';
        } else {
            try {
                $pdo->beginTransaction();

                // Të gjithë regjistrohen si 'client' në fillim
                $stmt = $pdo->prepare(
                    "INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_verified, status, email_verified_at)
                     VALUES (?, ?, ?, ?, ?, 'client', 0, 'active', NOW())"
                );
                $stmt->execute([$first, $last, $email, $phone, password_hash($pass, PASSWORD_BCRYPT)]);
                $newUserId = (int)$pdo->lastInsertId();

                // Nëse do të bëhet mjeshtër me firmë → krijo kërkesë
                if ($wantsArtisan) {
                    $pdo->prepare("
                        INSERT INTO artisan_requests
                            (user_id, company_name, company_id, phone, city_id, category_id, message, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                    ")->execute([
                        $newUserId, $company_name, $company_id, $phone,
                        $city_id ?: null, $category_id ?: null,
                        'Kërkesë për t\'u bërë mjeshtër.'
                    ]);
                }

                $pdo->commit();

                $_SESSION['user_id']   = $newUserId;
                $_SESSION['user_role'] = 'client';

                if ($wantsArtisan) {
                    $_SESSION['register_success'] = 'Llogaria u krijua! Kërkesa për firmën tënde është në pritje të aprovimit nga admini.';
                } else {
                    $_SESSION['register_success'] = 'Llogaria u krijua me sukses!';
                }
                header('Location: welcome.php');
                exit;

            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Gabim gjatë regjistrimit: ' . $e->getMessage();
            }
        }
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$cities     = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Regjistrohu — ThirrMjeshtrin</title>

    <!-- ANTI-FLASH -->
    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
            if (theme === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

 <link rel="stylesheet" href="assets/css/register.css?v=<?= time() ?>">
<link rel="stylesheet" href="assets/css/theme.css?v=<?= time() ?>">
<link rel="stylesheet" href="assets/css/chatbot.css?v=<?= time() ?>">
</head>
<body>

<!-- SPLASH -->
<div id="splash-screen" class="splash-screen">
    <div class="splash-content">
        <div class="splash-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
            <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
        </div>
        <p class="splash-tagline">Krijo llogarinë tënde</p>
        <div class="splash-loader"><div class="splash-dot"></div><div class="splash-dot"></div><div class="splash-dot"></div></div>
        <div class="splash-bar"><div class="splash-bar-fill"></div></div>
    </div>
</div>

<script>
(function () {
    var splashShown = sessionStorage.getItem('registerSplashShown');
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
            sessionStorage.setItem('registerSplashShown', 'true');
        }, 1600);
    }
})();
</script>

<!-- HEADER -->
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
            <a href="welcome.php">🏠 Home</a>
            <a href="login.php">Kyçu</a>
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="register-page">
    <div class="container" style="max-width:760px">

        <section class="register-hero">
            <span class="hero-eyebrow">👤 Regjistrim</span>
            <h1>Krijo <span class="grad">llogarinë tënde</span></h1>
            <p class="lead">Regjistrohu si klient ose si mjeshtër me firmë. Mjeshtrit me firmë verifikohen nga admini.</p>
        </section>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-card" novalidate>

            <div class="form-card-head">
                <div class="step-badge">1</div>
                <div>
                    <h2>Informacioni personal</h2>
                    <p>Plotëso të dhënat e tua bazë.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="first_name">Emër <span class="req">*</span></label>
                    <input id="first_name" type="text" name="first_name" required
                           placeholder="P.sh. Emri Yt" value="<?= e($_POST['first_name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="last_name">Mbiemër <span class="req">*</span></label>
                    <input id="last_name" type="text" name="last_name" required
                           placeholder="P.sh. Mbiemri Yt" value="<?= e($_POST['last_name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="email">Email <span class="req">*</span></label>
                    <input id="email" type="email" name="email" required
                           placeholder="emri@email.com" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="phone">Telefon</label>
                    <input id="phone" type="text" name="phone"
                           placeholder="P.sh. 060 123 456" value="<?= e($_POST['phone'] ?? '') ?>">
                </div>
                <div class="field field-full">
                    <label for="password">Fjalëkalimi <span class="req">*</span></label>
                    <input id="password" type="password" name="password" required minlength="6"
                           placeholder="Min. 6 karaktere">
                    <small class="hint">Duhet të ketë të paktën 6 karaktere.</small>
                </div>
            </div>

            <hr class="form-divider">

            <div class="form-card-head">
                <div class="step-badge">2</div>
                <div>
                    <h2>Lloji i llogarisë</h2>
                    <p>Zgjedh nëse je klient ose mjeshtër me firmë.</p>
                </div>
            </div>

            <label class="checkbox">
                <input type="checkbox" id="wantsArtisan" name="wants_artisan" value="1"
                       <?= !empty($_POST['wants_artisan']) ? 'checked' : '' ?>
                       onchange="document.getElementById('artisanFields').style.display = this.checked ? 'block' : 'none';">
                <span><strong>Jam mjeshtër me firmë</strong> — dua të publikoj shërbime. Kërkesa do të verifikohet nga admini.</span>
            </label>

            <div id="artisanFields" style="display: <?= !empty($_POST['wants_artisan']) ? 'block' : 'none' ?>;">
                <div class="form-grid" style="margin-top:18px;">
                    <div class="field field-full">
                        <label for="company_name">Emri i firmës <span class="req">*</span></label>
                        <input id="company_name" type="text" name="company_name" maxlength="150"
                               placeholder="P.sh. ElektroPro" value="<?= e($_POST['company_name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="company_id">Numri i biznesit (NUI/BI)</label>
                        <input id="company_id" type="text" name="company_id" maxlength="50"
                               value="<?= e($_POST['company_id'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="city_id">Qyteti</label>
                        <select id="city_id" name="city_id">
                            <option value="">Zgjedh</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['city_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="category_id">Kategoria kryesore</label>
                        <select id="category_id" name="category_id">
                            <option value="">Zgjedh</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg btn-publish">🚀 Krijo llogari</button>
                <a href="login.php" class="btn btn-lg btn-ghost">Ke llogari? Kyçu</a>
            </div>

        </form>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-bottom-inner" style="border-top:none; padding-top:24px;">
        <p>© <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!</p>
        <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank" rel="noopener">NeexCodee</a></p>
    </div>
</footer>

<script>
(function () {
    var menuToggle = document.getElementById('menuToggle');
    var mainNav = document.getElementById('mainNav');
    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', function () {
            var open = mainNav.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
})();
</script>

<script src="assets/js/theme.js"></script>
<script src="assets/js/chatbot.js"></script>
</body>
</html>