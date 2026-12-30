<?php
require_once __DIR__ . '/../includes/config.php';

$ok = false;
$msg = 'Lidhja është e pavlefshme ose ka skaduar. Kërko një email të ri verifikimi.';

if (!empty($_GET['token'])) {
    $token = trim($_GET['token']);
    $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE verify_token = ? AND verify_token_expires > NOW() LIMIT 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        $pdo->prepare("UPDATE users SET is_verified = 1, email_verified_at = NOW(), verify_token = NULL, verify_token_expires = NULL WHERE id = ?")
            ->execute([$user['id']]);
        $ok = true;
        $msg = 'Llogaria u verifikua me sukses! Mund të kyçesh tani.';
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikimi i emailit — ThirrMjeshtrin</title>

    <!-- ANTI-FLASH -->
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

    <link rel="stylesheet" href="assets/css/register.css?v=<?= time() ?>">
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= time() ?>">

    <style>
        .verify-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 60vh;
            padding: 40px 16px;
        }
        .verify-card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 22px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(224, 174, 59, 0.25);
        }
        html.dark .verify-card {
            background: #1E1B16;
            border-color: rgba(224, 174, 59, 0.30);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.35);
        }
        .verify-icon {
            width: 84px;
            height: 84px;
            margin: 0 auto 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 800;
        }
        .verify-icon.success {
            background: rgba(34, 197, 94, 0.12);
            color: #16a34a;
            border: 2px solid rgba(34, 197, 94, 0.35);
        }
        .verify-icon.error {
            background: rgba(239, 68, 68, 0.10);
            color: #dc2626;
            border: 2px solid rgba(239, 68, 68, 0.30);
        }
        .verify-card h1 {
            font-size: 26px;
            font-weight: 800;
            margin: 0 0 12px;
            color: #1f2937;
        }
        html.dark .verify-card h1 { color: #F2EEE4; }
        .verify-card p {
            font-size: 15px;
            line-height: 1.6;
            color: #6b7280;
            margin: 0 0 24px;
        }
        html.dark .verify-card p { color: #c9c1b3; }
        .verify-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .verify-actions .btn {
            width: 100%;
            justify-content: center;
        }
    </style>
</head>
<body>

<!-- HEADER -->
<header class="site-header">
    <div class="container header-inner">
        <a href="welcome.php" class="logo" aria-label="ThirrMjeshtrin — Ballina">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
            <span class="logo-tagline">Një thirrje, një mjeshtër!</span>
        </a>
        <nav class="main-nav">
            <a href="welcome.php">🏠 Home</a>
            <a href="login.php">Kyçu</a>
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="register-page">
    <div class="container">
        <div class="verify-wrap">
            <div class="verify-card">
                <div class="verify-icon <?= $ok ? 'success' : 'error' ?>">
                    <?= $ok ? '✓' : '!' ?>
                </div>

                <span class="hero-eyebrow"><?= $ok ? '📧 Email u verifikua' : '⚠️ Verifikimi dështoi' ?></span>

                <h1><?= $ok ? 'Llogaria u verifikua!' : 'Lidhje e pavlefshme' ?></h1>
                <p><?= htmlspecialchars($msg) ?></p>

                <div class="verify-actions">
                    <?php if ($ok): ?>
                        <a href="login.php" class="btn btn-primary btn-lg">🔓 Kyçu tani</a>
                        <a href="welcome.php" class="btn btn-ghost btn-lg">🏠 Kthehu në ballina</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary btn-lg">🔐 Shko te kyçja</a>
                        <a href="register.php" class="btn btn-ghost btn-lg">📝 Regjistrohu përsëri</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-bottom-inner" style="border-top:none; padding-top:24px;">
        <p>© <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!</p>
        <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank" rel="noopener">NeexCodee</a></p>
    </div>
</footer>

<script src="assets/js/theme.js"></script>
</body>
</html>