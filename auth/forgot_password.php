<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';

$error = '';
$sent  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Shkruaj një email të vlefshëm.';
    } else {
        $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Gjithmonë shfaq sukses (mos zbulosh nëse emaili ekziston)
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?")
                ->execute([$token, $user['id']]);

            $link = appUrl('reset_password.php?token=' . urlencode($token));

            $emailBody = emailTemplate(
                'K?rkove t? rivendos?sh fjal?kalimin e llogaris?.',
                'Rivendosja e fjal?kalimit',
                $user['first_name'],
                'Kemi marr? nj? k?rkes? p?r t? rivendosur fjal?kalimin e llogaris? t?nde. P?rdor butonin m? posht? p?r t? vendosur nj? fjal?kalim t? ri.',
                'Vendos fjal?kalim t? ri',
                $link,
                'Lidhja skadon pas 1 ore. N?se nuk e k?rkove ti, injoroje k?t? email; fjal?kalimi yt mbetet i sigurt.'
            );;

            dergoEmail(
                $email,
                'Rivendosja e fjalëkalimit — ThirrMjeshtrin',
                $emailBody,
                $user['first_name']
            );
        }
        $sent = true;
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Harrova fjalëkalimin — ThirrMjeshtrin</title>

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
        .forgot-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 60vh;
            padding: 40px 16px;
        }
        .forgot-card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 22px;
            padding: 36px 32px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(224, 174, 59, 0.25);
        }
        html.dark .forgot-card {
            background: #1E1B16;
            border-color: rgba(224, 174, 59, 0.30);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.35);
        }
        .forgot-card .forgot-head {
            text-align: center;
            margin-bottom: 26px;
        }
        .forgot-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            background: rgba(224, 174, 59, 0.12);
            border: 2px solid rgba(224, 174, 59, 0.35);
        }
        .forgot-icon.success {
            background: rgba(34, 197, 94, 0.12);
            border-color: rgba(34, 197, 94, 0.35);
        }
        .forgot-card h1 {
            font-size: 25px;
            font-weight: 800;
            margin: 0 0 8px;
            color: #1f2937;
        }
        html.dark .forgot-card h1 { color: #F2EEE4; }
        .forgot-card p.sub {
            font-size: 14.5px;
            color: #6b7280;
            margin: 0;
            line-height: 1.55;
        }
        html.dark .forgot-card p.sub { color: #c9c1b3; }
        .forgot-card .field-full { margin-bottom: 16px; }
        .forgot-card .form-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
        .forgot-card .form-actions .btn { width: 100%; justify-content: center; }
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
        <div class="forgot-wrap">
            <div class="forgot-card">

                <?php if ($sent): ?>
                    <div class="forgot-head">
                        <div class="forgot-icon success">📧</div>
                        <span class="hero-eyebrow">✅ Email u dërgua</span>
                        <h1>Kontrollo emailin tënd!</h1>
                        <p class="sub">Nëse emaili ekziston në sistem, të dërguam një lidhje rivendosjeje. Kontrollo kutinë hyrëse (dhe Spam). Lidhja skadon pas 1 ore.</p>
                    </div>
                    <div class="form-actions">
                        <a href="login.php" class="btn btn-primary btn-lg">🔓 Kthehu te kyçja</a>
                        <a href="forgot_password.php" class="btn btn-ghost btn-lg">🔄 Dërgo përsëri</a>
                    </div>

                <?php else: ?>
                    <div class="forgot-head">
                        <div class="forgot-icon">🔐</div>
                        <span class="hero-eyebrow">🔑 Rivendosja</span>
                        <h1>Harrova fjalëkalimin</h1>
                        <p class="sub">Shkruaj emailin tënd dhe do të marrësh një lidhje për të vendosur fjalëkalim të ri.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="field field-full">
                            <label for="email">Email <span class="req">*</span></label>
                            <input id="email" type="email" name="email" required
                                   placeholder="emri@email.com" autocomplete="email"
                                   value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">📧 Dërgo lidhjen</button>
                            <a href="login.php" class="btn btn-ghost btn-lg">↩️ Kthehu te kyçja</a>
                        </div>
                    </form>
                <?php endif; ?>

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
