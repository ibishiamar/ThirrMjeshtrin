<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/listing_delete.php';

$user = currentUser();
if (!$user) { header('Location: login.php'); exit; }

if ($user['role'] !== 'artisan') {
    $_SESSION['error'] = 'Vetëm llogaritë e mjeshtërve mund të ndryshojnë cilësimet.';
    header('Location: welcome.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}

// ============ RUAJTJA E PROFILIT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_profile') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($first_name === '' || $last_name === '' || $email === '') {
        $error = 'Emri, mbiemri dhe emaili janë të detyrueshme.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email i pavlefshëm.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $error = 'Ky email është regjistruar tashmë.';
        } else {
            $updatePassword = false;
            if ($new_password !== '') {
                if ($new_password !== $confirm_password) {
                    $error = 'Fjalëkalimi i ri dhe konfirmimi nuk përputhen.';
                } elseif (strlen($new_password) < 6) {
                    $error = 'Fjalëkalimi i ri duhet të paktën 6 karaktere.';
                } elseif (!password_verify($current_password, $user['password_hash'])) {
                    $error = 'Fjalëkalimi aktual është i pasaktë.';
                } else {
                    $updatePassword = true;
                }
            }

            if (!$error) {
                if ($updatePassword) {
                    $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, password_hash=? WHERE id=?");
                    $stmt->execute([$first_name, $last_name, $email, $phone, password_hash($new_password, PASSWORD_BCRYPT), $user['id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=?");
                    $stmt->execute([$first_name, $last_name, $email, $phone, $user['id']]);
                }
                $_SESSION['settings_success'] = true;
                header('Location: settings.php');
                exit;
            }
        }
    }
}

// ============ FSHIRJA E LLOGARISË ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_account') {
    $confirm_delete = $_POST['confirm_delete'] ?? '';
    if ($confirm_delete !== 'FSHI') {
        $error = "Shkruaj \"FSHI\" p\u{00eb}r t\u{00eb} konfirmuar fshirjen e llogaris\u{00eb}.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id FROM artisan_profiles WHERE user_id = ?');
            $stmt->execute([$user['id']]);
            $listingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $deletedFiles = [];
            foreach ($listingIds as $listingId) {
                $files = deleteArtisanListing($pdo, (int)$listingId, (int)$user['id']);
                if ($files !== null) $deletedFiles = array_merge($deletedFiles, $files);
            }
            $pdo->prepare('DELETE FROM reviews WHERE user_id = ?')->execute([$user['id']]);
            $pdo->prepare('DELETE FROM artisan_requests WHERE user_id = ?')->execute([$user['id']]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$user['id']]);
            $pdo->commit();
            deleteListingFiles($deletedFiles);
            session_destroy();
            header('Location: welcome.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Account deletion failed for user ID ' . (int)$user['id']);
            $error = "Llogaria nuk u fshi. Provo p\u{00eb}r s\u{00eb}ri ose kontakto administratorin.";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$freshUser = $stmt->fetch();

$initials = mb_strtoupper(mb_substr($freshUser['first_name'], 0, 1) . mb_substr($freshUser['last_name'], 0, 1));
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cilësimet — ThirrMjeshtrin</title>

    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
            if (theme === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/settings.css?v=2">
    <link rel="stylesheet" href="assets/css/chatbot.css">
</head>
<body>

<!-- SPLASH SCREEN -->
<div id="splash-screen" class="splash-screen">
    <div class="splash-content">
        <div class="splash-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
            <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
        </div>
        <p class="splash-tagline">Cilësimet e llogarisë</p>
        <div class="splash-loader">
            <div class="splash-dot"></div>
            <div class="splash-dot"></div>
            <div class="splash-dot"></div>
        </div>
        <div class="splash-bar"><div class="splash-bar-fill"></div></div>
    </div>
</div>

<header>
    <div class="container header-inner">
        <a href="index.php" class="logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
        </a>
        <nav>
            <a href="index.php">🏠 Home</a>
            <a href="dashboard.php">📋 Paneli im</a>    
            <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Ndrysho temën" title="Ndrysho temën">
                <span class="theme-icon">🌙</span>
            </button>
        </nav>
    </div>
</header>

<main class="container">

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div>
            <h1>⚙️ Cilësimet e llogarisë</h1>
            <p>Menaxho të dhënat personale, fjalëkalimin dhe preferencat e llogarisë tënde.</p>
        </div>
        <a href="dashboard.php" class="btn btn-lg">← Kthehu te paneli</a>
    </section>

    <!-- ALERTS -->
    <?php if (!empty($_SESSION['settings_success'])): ?>
        <div class="alert alert-success toast" data-toast="Cilësimet u ruajtën me sukses!">✅ Cilësimet u ruajtën me sukses!</div>
        <?php unset($_SESSION['settings_success']); ?>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- LAYOUT: 2 KOLONA -->
    <div class="settings-grid">

        <!-- KOLONA KRYESORE -->
        <div class="settings-main">

            <!-- PROFILI -->
            <section class="form-card profile-card">
                <div class="form-card-header">
                    <h2>👤 Profili im</h2>
                    <p>Përditëso të dhënat personale dhe fjalëkalimin tënd.</p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="save_profile">

                    <div class="form-section">
                        <h3>📇 Të dhënat personale</h3>
                        <div class="form-grid">
                            <div class="form-field">
                                <label>Emër <span class="required">*</span></label>
                                <input type="text" name="first_name" required value="<?= e($freshUser['first_name']) ?>">
                            </div>
                            <div class="form-field">
                                <label>Mbiemër <span class="required">*</span></label>
                                <input type="text" name="last_name" required value="<?= e($freshUser['last_name']) ?>">
                            </div>
                            <div class="form-field">
                                <label>Email <span class="required">*</span></label>
                                <input type="email" name="email" required value="<?= e($freshUser['email']) ?>">
                            </div>
                            <div class="form-field">
                                <label>Telefon</label>
                                <input type="tel" name="phone" value="<?= e($freshUser['phone'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>🔐 Ndrysho fjalëkalimin</h3>
                        <p class="field-hint" style="margin-bottom:12px">
                            Lëri bosh nëse nuk dëshiron të ndryshosh fjalëkalimin.
                        </p>
                        <div class="form-grid">
                            <div class="form-field form-field-full">
                                <label>Fjalëkalimi aktual</label>
                                <input type="password" name="current_password" autocomplete="current-password" placeholder="Fjalëkalimi yt aktual">
                            </div>
                            <div class="form-field">
                                <label>Fjalëkalimi i ri</label>
                                <input type="password" name="new_password" minlength="6" autocomplete="new-password" placeholder="Min. 6 karaktere">
                            </div>
                            <div class="form-field">
                                <label>Konfirmo fjalëkalimin e ri</label>
                                <input type="password" name="confirm_password" minlength="6" autocomplete="new-password" placeholder="Përsërit fjalëkalimin">
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg">💾 Ruaj ndryshimet</button>
                    </div>
                </form>
            </section>

            <!-- PREFERENCAT E TEMËS -->
            <section class="form-card theme-card">
                <div class="form-card-header">
                    <h2>🎨 Preferencat e pamjes</h2>
                    <p>Zgjidh temën që të preferosh — e ruajtur në pajisjen tënde.</p>
                </div>

                <div class="theme-options">
                    <button type="button" class="theme-option" onclick="setTheme('light')" id="themeLight">
                        <span class="theme-option-icon">☀️</span>
                        <span class="theme-option-label">Light Mode</span>
                        <span class="theme-option-desc">Sfond i bardhë, i ndritshëm</span>
                    </button>
                    <button type="button" class="theme-option" onclick="setTheme('dark')" id="themeDark">
                        <span class="theme-option-icon">🌙</span>
                        <span class="theme-option-label">Night Mode</span>
                        <span class="theme-option-desc">Sfond i errët, i qetë</span>
                    </button>
                </div>
            </section>

            <!-- ZONA E RREZIKUT -->
            <section class="form-card danger-card">
                <div class="form-card-header">
                    <h2>⚠️ Zona e rrezikut</h2>
                    <p>Veprime të pakthyeshme — ki kujdes!</p>
                </div>

                <form method="post" onsubmit="return confirm('A je i sigurt që dëshiron të fshish llogarinë? Ky veprim nuk mund të kthehet!');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="delete_account">

                    <p class="danger-text">
                        Fshirja e llogarisë do të heqë <strong>të gjitha publikimet e tua</strong>
                        dhe <strong>llogarinë tënde</strong> përgjithmonë. Ky veprim nuk mund të kthehet.
                    </p>

                    <div class="form-field">
                        <label>Shkruaj <strong>FSHI</strong> për të konfirmuar</label>
                        <input type="text" name="confirm_delete" required placeholder="FSHI">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-danger btn-lg">🗑️ Fshi llogarinë përgjithmonë</button>
                    </div>
                </form>
            </section>

        </div>

        <!-- KOLONA ANËSORE (ASIDE) -->
        <aside class="settings-aside">

            <!-- Profili -->
            <div class="aside-card aside-profile">
                <div class="aside-avatar"><?= e($initials) ?></div>
                <h4><?= e($freshUser['first_name'] . ' ' . $freshUser['last_name']) ?></h4>
                <p>📧 <?= e($freshUser['email']) ?></p>
                <span class="aside-badge">✅ Llogari aktive</span>
            </div>

            <!-- Këshilla sigurie -->
            <div class="aside-card">
                <h3>🔒 Siguria e llogarisë</h3>
                <ul class="aside-list">
                    <li><strong>Fjalëkalim i fortë</strong> — Përdor të paktën 8 karaktere me shkronja e numra.</li>
                    <li><strong>Email i vlefshëm</strong> — Për rikuperim në rast harrese.</li>
                    <li><strong>Telefon aktiv</strong> — Klientët të kontaktojnë direkt.</li>
                    <li><strong>Mos ndaj</strong> — Askush nga ekipi nuk të kërkon fjalëkalimin.</li>
                </ul>
            </div>

            <!-- Këshilla profili -->
            <div class="aside-card">
                <h3>💡 Këshilla të shpejta</h3>
                <ul class="aside-list">
                    <li><strong>Përditëso të dhënat</strong> — Mbaj kontaktin të saktë.</li>
                    <li><strong>Foto reale</strong> — Rrit besimin te klientët.</li>
                    <li><strong>Përshkrim i qartë</strong> — Shpjego shërbimet.</li>
                </ul>
            </div>

        </aside>

    </div>
</main>

<footer>
    <div class="container">
        © <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!
        <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank">NeexCodee</a></p>
    </div>
</footer>

<div id="toast-container"></div>

<script>
// ===== SPLASH =====
(function () {
    var splashShown = sessionStorage.getItem('settingsSplashShown');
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
            sessionStorage.setItem('settingsSplashShown', 'true');
        }, 1400);
    }
})();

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

// ===== THEME PREFERENCES =====
function setTheme(theme) {
    localStorage.setItem('theme', theme);
    if (theme === 'dark') {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
    updateThemeButtons();
    showToast(theme === 'dark' ? '🌙 Night Mode aktivizuar' : '☀️ Light Mode aktivizuar');
}

function updateThemeButtons() {
    const isDark = document.documentElement.classList.contains('dark');
    const lightBtn = document.getElementById('themeLight');
    const darkBtn = document.getElementById('themeDark');
    if (lightBtn && darkBtn) {
        lightBtn.classList.toggle('active', !isDark);
        darkBtn.classList.toggle('active', isDark);
    }
}

updateThemeButtons();

// ===== THEME TOGGLE NË HEADER =====
var themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
    themeToggle.addEventListener('click', function () {
        var isDark = document.documentElement.classList.contains('dark');
        setTheme(isDark ? 'light' : 'dark');
    });
}
</script>

<script src="assets/js/theme.js"></script>
<script src="assets/js/chatbot.js"></script>

</body>
</html>
