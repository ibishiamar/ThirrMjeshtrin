<?php
require __DIR__ . '/../config.php';

// Nëse admini është tashmë i kyçur
if (currentAdmin()) {
    header('Location: admin.php');
    exit;
}

$error = '';
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $adminName = trim(preg_replace('/\s+/', ' ', (string)($_POST['admin_name'] ?? '')));
    $pass  = $_POST['password'] ?? '';

    if ($adminName === '' || $pass === '') {
        $error = 'Plotëso emrin dhe fjalëkalimin.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users
                               WHERE role = 'admin'
                                 AND (LOWER(TRIM(CONCAT(first_name, ' ', last_name))) = LOWER(?)
                                      OR LOWER(TRIM(first_name)) = LOWER(?))
                               ORDER BY id ASC LIMIT 2");
        $stmt->execute([$adminName, $adminName]);
        $matchingAdmins = $stmt->fetchAll();
        $admin = count($matchingAdmins) === 1 ? $matchingAdmins[0] : null;

        if (!$admin || !password_verify($pass, $admin['password_hash'])) {
            $error = 'Emri ose fjalëkalimi është i pasaktë.';
        } elseif ($admin['status'] !== 'active') {
            $error = 'Llogaria jote admin nuk është aktive.';
        } else {
            session_regenerate_id(true);

            // Ruaj VETËM admin_id — user_id mbetet i paprekur
            $_SESSION['admin_id']   = (int)$admin['id'];
            $_SESSION['admin_role'] = 'admin';
            $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];

            $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")
                ->execute([(int)$admin['id']]);

            header('Location: admin.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<title>Hyrje Admin — ThirrMjeshtrin</title>
<script>
(function () { var t = localStorage.getItem('theme') || 'light'; if (t === 'dark') document.documentElement.classList.add('dark'); })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/admin.css">
<link rel="stylesheet" href="assets/css/admin-login.css?v=1">
<link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body class="admin-login-body admin-name-login-body">
<main class="admin-name-login-wrap">
  <section class="admin-name-login-card">
    <header class="admin-name-login-hero">
      <div class="admin-name-login-mark" aria-hidden="true">🛡️</div>
      <span class="admin-name-login-kicker">THIRRMJESHTRIN ? ADMIN</span>
      <h1>Mirë se u ktheve</h1>
      <p>Hyr në panelin e administrimit me emrin dhe fjalëkalimin tënd.</p>
    </header>

    <form method="post" class="admin-name-login-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <?php if ($error): ?>
        <div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <div class="admin-field">
        <label for="admin_name">Emri i plotë <span class="req">*</span></label>
        <input id="admin_name" type="text" name="admin_name" required autofocus autocomplete="username"
               placeholder="Emër Mbiemër" value="<?= e($_POST['admin_name'] ?? '') ?>">
        <small>Shkruaj emrin ose emrin e plotë siç është regjistruar.</small>
      </div>

      <div class="admin-field">
        <label for="password">Fjalëkalimi <span class="req">*</span></label>
        <div class="admin-name-login-password-wrap">
          <input id="password" type="password" name="password" required minlength="6" autocomplete="current-password"
                 placeholder="Fjalëkalimi yt">
          <button type="button" class="admin-name-login-toggle" aria-label="Shfaq fjalëkalimin">Shfaq</button>
        </div>
      </div>

      <button type="submit" class="admin-btn admin-btn-primary admin-btn-block admin-name-login-submit">
        <span>Hyr në panel</span><span aria-hidden="true">→</span>
      </button>
    </form>

    <footer class="admin-name-login-footer">
      <?php if ($adminCount === 0): ?>
        <a href="adminregister.php">Krijo llogarinë e parë admin</a>
      <?php endif; ?>
      <a href="../welcome.php">← Kthehu te faqja kryesore</a>
    </footer>
  </section>
</main>

<script>
document.querySelectorAll('.admin-name-login-toggle').forEach(function (button) {
  button.addEventListener('click', function () {
    var input = document.getElementById('password');
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Fshih' : 'Shfaq';
    button.setAttribute('aria-label', show ? 'Fshih fjalëkalimin' : 'Shfaq fjalëkalimin');
  });
});
</script>

</body>
</html>
