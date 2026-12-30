<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password_hash'])) {
        $error = 'Email ose fjalëkalim i pasaktë.';
    } elseif ($user['role'] !== 'admin' && !empty($user['verify_token']) && empty($user['email_verified_at'])) {
        $error = 'Verifiko emailin nga lidhja qÃ« tÃ« dÃ«rguam para se tÃ« kyÃ§esh.';
    } elseif ($user['status'] !== 'active') {
        $error = 'Llogaria jote nuk është aktive. Kontakto administratorin.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'];

        // Përditëso last_login_at
        $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")
            ->execute([$user['id']]);

        // Ridrejto sipas rolit
        if ($user['role'] === 'admin') {
            if (is_dir(__DIR__ . '/admin') && file_exists(__DIR__ . '/admin/index.php')) {
                header('Location: admin/index.php');
                exit;
            }
            header('Location: dashboard.php');
            exit;
        }

        if ($user['role'] === 'artisan') {
            if ((int)($user['is_verified'] ?? 0) === 1) {
                header('Location: dashboard.php');
                exit;
            }
            header('Location: behu_mjeshtër.php');
            exit;
        }

        // Klient
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kyçu — ThirrMjeshtrin</title>

    <!-- ANTI-FLASH: para CSS-së -->
    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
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

    <link rel="stylesheet" href="assets/css/login.css?v=3">
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/chatbot.css">

    <style>
        .pw-field-wrap {
            position: relative;
        }
        .pw-field-wrap input[type="password"],
        .pw-field-wrap input[type="text"] {
            padding-right: 46px;
        }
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
    </style>
</head>
<body>

<!-- SPLASH SCREEN -->
<div id="splash-screen" class="splash-screen">
    <div class="splash-content">
        <div class="splash-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
            <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
        </div>
        <p class="splash-tagline">Kyçu në llogarinë tënde</p>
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
    var splashShown = sessionStorage.getItem('loginSplashShown');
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
            sessionStorage.setItem('loginSplashShown', 'true');
        }, 1600);
    }
})();
</script>

<!-- HEADER -->
<header>
    <div class="container header-inner">
        <a href="welcome.php" class="logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
        </a>
        <nav>
            <a href="welcome.php">🏠 Home</a>
            <a href="register.php">Regjistrohu</a>
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="container login-main">
    <section class="login-card">
        <div class="login-header">
            <span class="login-badge">🔐 Hyrje</span>
            <h1>Kyçu në llogarinë tënde</h1>
            <p>Ky Login shërben vetem për Mjeshtrit — hyr me email dhe fjalëkalim.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= e($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['register_success'])): ?>
            <div class="alert alert-success">✅ <?= e($_SESSION['register_success']) ?></div>
            <?php unset($_SESSION['register_success']); ?>
        <?php endif; ?>

        <form method="post" class="login-form" novalidate>
            <div class="form-field">
                <label for="email">Email <span class="required">*</span></label>
                <input id="email" type="email" name="email" required autocomplete="email" autofocus
                       placeholder="emri@email.com"
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="password">Fjalëkalimi <span class="required">*</span></label>

                <div class="pw-field-wrap">
                    <input id="password" type="password" name="password" required minlength="6"
                           autocomplete="current-password"
                           placeholder="Fjalëkalimi yt">
                    <button type="button" class="pw-toggle" id="pwToggle"
                            aria-label="Shfaq ose fsheh fjalëkalimin"
                            title="Shfaq / fsheh fjalëkalimin">👁️</button>
                </div>

                <div style="text-align:right; margin-top:6px;">
                    <a href="forgot_password.php" style="font-size:13px; color:#f59e0b; text-decoration:none;">
                        Harrova fjalëkalimin?
                    </a>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">🔓 Hyr</button>

            <p class="login-alt">
                Nuk ke llogari? <a href="register.php">Regjistrohu tani</a>
            </p>
        </form>
    </section>
</main>

<footer>
    <div class="container">
        <p>© <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!</p>
        <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank">NeexCodee</a></p>
    </div>
</footer>

<script src="assets/js/theme.js"></script>
<script src="assets/js/chatbot.js"></script>

<script>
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
</script>

</body>
</html>
