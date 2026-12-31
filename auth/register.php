<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';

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
                $verifyToken = bin2hex(random_bytes(32));
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_verified, status, email_verified_at, verify_token, verify_token_expires)
                     VALUES (?, ?, ?, ?, ?, 'client', 0, 'active', NULL, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))"
                );
                $stmt->execute([$first, $last, $email, $phone, password_hash($pass, PASSWORD_BCRYPT), $verifyToken]);
                $newUserId = (int)$pdo->lastInsertId();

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

                $emriPlote = $first . ' ' . $last;

                // --- 1) NJOFTIM NË GMAIL-IN E KOMPANISË ---
                dergoEmail(
                    'neexcodee@gmail.com',
                    'Përdorues i ri u regjistrua — ThirrMjeshtrin',
                    "<h2>Regjistrim i ri</h2>
                     <p><b>Emri:</b> {$emriPlote}</p>
                     <p><b>Email:</b> {$email}</p>
                     <p><b>Telefon:</b> {$phone}</p>
                     <p><b>Lloji:</b> " . ($wantsArtisan ? 'Mjeshtër me firmë' : 'Klient') . "</p>
                     <p><b>Koha:</b> " . date('Y-m-d H:i:s') . "</p>"
                );

                // --- 2) EMAIL VERIFIKIMI PËR PËRDORUESIN ---
                $verifyLink = appUrl('verify_email.php?token=' . urlencode($verifyToken));
                dergoEmail(
                    $email,
                    'Verifiko llogarinë tënde — ThirrMjeshtrin',
                    emailTemplate(
                        'Konfirmo adresën e emailit për të përfunduar regjistrimin.',
                        'Verifiko llogarinë tënde',
                        $emriPlote,
                        'Mirë se erdhe në ThirrMjeshtrin. Konfirmo adresën e emailit për të aktivizuar llogarinë dhe për të vazhduar.',
                        'Verifiko emailin',
                        $verifyLink,
                        'Lidhja e verifikimit skadon pas 24 orësh.'
                    ),
                    $emriPlote
                );

                $_SESSION['user_id']   = $newUserId;
                $_SESSION['user_role'] = 'client';

                if ($wantsArtisan) {
                    $_SESSION['register_success'] = 'Llogaria u krijua! Kërkesa për firmën tënde është në pritje të aprovimit nga admini. Kontrollo emailin për verifikim.';
                } else {
                    $_SESSION['register_success'] = 'Llogaria u krijua me sukses! Kontrollo emailin për verifikim.';
                }
                header('Location: welcome.php');
                exit;

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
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

    <style>
        /* Fusha e fjalëkalimit me buton shfaq/fsheh */
        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 46px; }
        .pw-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
            padding: 6px;
            opacity: 0.65;
            transition: opacity 0.2s ease;
            color: inherit;
        }
        .pw-toggle:hover { opacity: 1; }

        /* Treguesi i forcës së fjalëkalimit */
        .pw-strength {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            font-size: 12px;
            font-weight: 600;
        }
        .pw-bars {
            display: flex;
            gap: 4px;
            flex: 1;
        }
        .pw-bar {
            height: 5px;
            flex: 1;
            border-radius: 3px;
            background: rgba(0,0,0,0.10);
            transition: background 0.25s ease;
        }
        html.dark .pw-bar { background: rgba(255,255,255,0.10); }
        .pw-bar.active-weak   { background: #ef4444; }
        .pw-bar.active-medium { background: #f59e0b; }
        .pw-bar.active-strong { background: #22c55e; }
        .pw-label { min-width: 82px; text-align: right; }
        .pw-label.weak   { color: #ef4444; }
        .pw-label.medium { color: #f59e0b; }
        .pw-label.strong { color: #22c55e; }

        /* Paneli i mjeshtrit me animacion të lehtë */
        #artisanFields {
            overflow: hidden;
            transition: max-height 0.35s ease, opacity 0.25s ease;
            max-height: 0;
            opacity: 0;
        }
        #artisanFields.open {
            max-height: 620px;
            opacity: 1;
        }

        /* Kutia e informacionit për mjeshtrit */
        .artisan-info {
            margin-top: 16px;
            padding: 13px 15px;
            border-radius: 12px;
            background: rgba(224, 174, 59, 0.10);
            border: 1px solid rgba(224, 174, 59, 0.30);
            font-size: 13px;
            line-height: 1.55;
        }
        html.dark .artisan-info {
            background: rgba(224, 174, 59, 0.07);
            border-color: rgba(224, 174, 59, 0.25);
        }
        .artisan-info strong { display: block; margin-bottom: 4px; }

        /* Badge i vogël te checkbox */
        .artisan-badge {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 8px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            border-radius: 999px;
            background: rgba(224, 174, 59, 0.18);
            color: #b8860b;
            vertical-align: middle;
        }
        html.dark .artisan-badge {
            background: rgba(224, 174, 59, 0.14);
            color: #f0c85a;
        }
    </style>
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
                    <div class="pw-wrap">
                        <input id="password" type="password" name="password" required minlength="6"
                               placeholder="Min. 6 karaktere">
                        <button type="button" class="pw-toggle" id="pwToggle"
                                aria-label="Shfaq ose fsheh fjalëkalimin"
                                title="Shfaq / fsheh fjalëkalimin">👁️</button>
                    </div>

                    <div class="pw-strength" aria-live="polite">
                        <div class="pw-bars">
                            <div class="pw-bar" id="pwBar1"></div>
                            <div class="pw-bar" id="pwBar2"></div>
                            <div class="pw-bar" id="pwBar3"></div>
                            <div class="pw-bar" id="pwBar4"></div>
                        </div>
                        <span class="pw-label" id="pwLabel">—</span>
                    </div>
                    <small class="hint">Përdor të paktën 6 karaktere (më mirë me shkronja, numra dhe simbole).</small>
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
                       <?= !empty($_POST['wants_artisan']) ? 'checked' : '' ?>>
                <span>
                    <strong>Jam mjeshtër me firmë</strong>
                    <span class="artisan-badge">Pro</span>
                    — dua të publikoj shërbime. Kërkesa do të verifikohet nga admini.
                </span>
            </label>

            <div id="artisanFields" class="<?= !empty($_POST['wants_artisan']) ? 'open' : '' ?>">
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

                <div class="artisan-info">
                    <strong>💡 Si funksionon?</strong>
                    Pas regjistrimit, kërkesa për firmën tënde shqyrtohet nga admini. Kur të aprovohët, do të mund të publikosh shërbimet dhe të marrësh kërkesa nga klientët.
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

<script>
/* Shfaq/fsheh fjalëkalimin */
(function () {
    var pw = document.getElementById('password');
    var btn = document.getElementById('pwToggle');
    if (!pw || !btn) return;
    btn.addEventListener('click', function () {
        if (pw.type === 'password') {
            pw.type = 'text';
            btn.textContent = '🙈';
            btn.setAttribute('aria-label', 'Fsheh fjalëkalimin');
        } else {
            pw.type = 'password';
            btn.textContent = '👁️';
            btn.setAttribute('aria-label', 'Shfaq fjalëkalimin');
        }
        pw.focus();
    });
})();

/* Treguesi i forcës së fjalëkalimit */
(function () {
    var pw = document.getElementById('password');
    if (!pw) return;
    var bars = [
        document.getElementById('pwBar1'),
        document.getElementById('pwBar2'),
        document.getElementById('pwBar3'),
        document.getElementById('pwBar4')
    ];
    var label = document.getElementById('pwLabel');

    function score(val) {
        var s = 0;
        if (val.length >= 6) s++;
        if (val.length >= 10) s++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) s++;
        if (/[0-9]/.test(val)) s++;
        if (/[^A-Za-z0-9]/.test(val)) s++;
        return Math.min(s, 4);
    }

    function update() {
        var val = pw.value || '';
        var s = score(val);
        bars.forEach(function (b) {
            b.className = 'pw-bar';
        });
        label.className = 'pw-label';
        label.textContent = '—';

        if (!val) return;

        var cls = s <= 1 ? 'weak' : (s <= 2 ? 'medium' : 'strong');
        var text = s <= 1 ? 'Dobët' : (s <= 2 ? 'Mesatare' : 'E fortë');

        for (var i = 0; i < s; i++) {
            bars[i].classList.add('active-' + cls);
        }
        label.classList.add(cls);
        label.textContent = text;
    }

    pw.addEventListener('input', update);
    update();
})();

/* Animacion i panelit të mjeshtrit + info */
(function () {
    var chk = document.getElementById('wantsArtisan');
    var box = document.getElementById('artisanFields');
    if (!chk || !box) return;

    function sync() {
        if (chk.checked) {
            box.classList.add('open');
        } else {
            box.classList.remove('open');
        }
    }
    chk.addEventListener('change', sync);
    sync();
})();
</script>

<script src="assets/js/theme.js"></script>
<script src="assets/js/chatbot.js"></script>
</body>
</html>
