<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';
$done  = false;
$token = $_GET['token'] ?? ($_POST['token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($token === '') {
        $error = 'Token mungon.';
    } elseif (strlen($pass) < 6) {
        $error = 'Fjalëkalimi duhet të paktën 6 karaktere.';
    } elseif ($pass !== $pass2) {
        $error = 'Fjalëkalimet nuk përputhen.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Lidhja është e pavlefshme ose ka skaduar. Kërko një të re.';
        } else {
            // A valid reset link proves access to this mailbox. Use it to finish
            // email verification too, otherwise login remains blocked after reset.
            $pdo->prepare("UPDATE users
                           SET password_hash = ?,
                               reset_token = NULL,
                               reset_token_expires = NULL,
                               email_verified_at = COALESCE(email_verified_at, NOW()),
                               verify_token = NULL,
                               verify_token_expires = NULL
                           WHERE id = ?")
                ->execute([password_hash($pass, PASSWORD_BCRYPT), $user['id']]);
            $done = true;
        }
    }
}

// Kontrollo nëse tokeni është i vlefshëm për shfaqjen e formularit
$validToken = false;
if (!$done && $token !== '') {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
    $stmt->execute([$token]);
    $validToken = (bool)$stmt->fetch();
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fjalëkalim i ri — ThirrMjeshtrin</title>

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
        .reset-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 60vh;
            padding: 40px 16px;
        }
        .reset-card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 22px;
            padding: 36px 32px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(224, 174, 59, 0.25);
        }
        html.dark .reset-card {
            background: #1E1B16;
            border-color: rgba(224, 174, 59, 0.30);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.35);
        }
        .reset-card .reset-head {
            text-align: center;
            margin-bottom: 26px;
        }
        .reset-icon {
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
        .reset-icon.success {
            background: rgba(34, 197, 94, 0.12);
            border-color: rgba(34, 197, 94, 0.35);
        }
        .reset-icon.error {
            background: rgba(239, 68, 68, 0.10);
            border-color: rgba(239, 68, 68, 0.30);
        }
        .reset-card h1 {
            font-size: 25px;
            font-weight: 800;
            margin: 0 0 8px;
            color: #1f2937;
        }
        html.dark .reset-card h1 { color: #F2EEE4; }
        .reset-card p.sub {
            font-size: 14.5px;
            color: #6b7280;
            margin: 0;
            line-height: 1.55;
        }
        html.dark .reset-card p.sub { color: #c9c1b3; }
        .reset-card .field-full { margin-bottom: 16px; }
        .reset-card .form-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
        .reset-card .form-actions .btn { width: 100%; justify-content: center; }
        .pw-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 16px;
            opacity: 0.7;
            padding: 4px;
        }
        .pw-toggle:hover { opacity: 1; }
        .pw-wrap { position: relative; }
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
        <div class="reset-wrap">
            <div class="reset-card">

                <?php if ($done): ?>
                    <div class="reset-head">
                        <div class="reset-icon success">✓</div>
                        <span class="hero-eyebrow">✅ Sukses</span>
                        <h1>Fjalëkalimi u ndryshua!</h1>
                        <p class="sub">Emaili u konfirmua dhe fjalekalimi u ndryshua. Tani mund te hysh ne llogari.</p>
                    </div>
                    <div class="form-actions">
                        <a href="login.php" class="btn btn-primary btn-lg">🔓 Kyçu tani</a>
                        <a href="welcome.php" class="btn btn-ghost btn-lg">🏠 Kthehu në ballina</a>
                    </div>

                <?php elseif ($validToken): ?>
                    <div class="reset-head">
                        <div class="reset-icon">🔑</div>
                        <span class="hero-eyebrow">🔐 Rivendosja</span>
                        <h1>Vendos fjalëkalim të ri</h1>
                        <p class="sub">Shkruaj fjalëkalimin e ri (min. 6 karaktere) dhe përsërite për siguri.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="token" value="<?= e($token) ?>">

                        <div class="field field-full">
                            <label for="password">Fjalëkalimi i ri <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input id="password" type="password" name="password" required minlength="6"
                                       placeholder="Min. 6 karaktere" autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('password', this)" aria-label="Shfaq/fsheh fjalëkalimin">👁️</button>
                            </div>
                        </div>

                        <div class="field field-full">
                            <label for="password2">Përsërit fjalëkalimin <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input id="password2" type="password" name="password2" required minlength="6"
                                       placeholder="Përsërit fjalëkalimin" autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('password2', this)" aria-label="Shfaq/fsheh fjalëkalimin">👁️</button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">💾 Ruaj fjalëkalimin</button>
                            <a href="login.php" class="btn btn-ghost btn-lg">↩️ Kthehu te kyçja</a>
                        </div>
                    </form>

                <?php else: ?>
                    <div class="reset-head">
                        <div class="reset-icon error">!</div>
                        <span class="hero-eyebrow">⚠️ Lidhje e pavlefshme</span>
                        <h1>Lidhja ka skaduar</h1>
                        <p class="sub">Lidhja e rivendosjes është e pavlefshme ose ka kaluar 1 orë. Kërko një lidhje të re.</p>
                    </div>
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?= e($error) ?></div>
                    <?php endif; ?>
                    <div class="form-actions">
                        <a href="forgot_password.php" class="btn btn-primary btn-lg">📧 Kërko lidhje të re</a>
                        <a href="login.php" class="btn btn-ghost btn-lg">↩️ Kthehu te kyçja</a>
                    </div>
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
<script>
function togglePw(id, btn) {
    var input = document.getElementById(id);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}
</script>
</body>
</html>
