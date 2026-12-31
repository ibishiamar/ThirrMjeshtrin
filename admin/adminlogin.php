<?php
require __DIR__ . '/../config.php';

// Nëse admini është tashmë i kyçur
if (currentAdmin()) {
    header('Location: admin.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Plotëso email-in dhe fjalëkalimin.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($pass, $admin['password_hash'])) {
            $error = 'Email ose fjalëkalim i pasaktë.';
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
<link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body class="admin-login-body">

<div class="admin-login-wrap">
  <form method="post" class="admin-login-card" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="admin-login-logo">
      <span>⚙️</span>
      <h1>Admin Panel</h1>
    </div>
    <p class="admin-login-sub">Hyr me llogarinë tënde admin.</p>

    <?php if ($error): ?>
      <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="admin-field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" required autofocus
             placeholder="admin@email.com" value="<?= e($_POST['email'] ?? '') ?>">
    </div>

    <div class="admin-field">
      <label for="password">Fjalëkalimi</label>
      <input id="password" type="password" name="password" required minlength="6"
             placeholder="Fjalëkalimi yt">
    </div>

    <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">🔓 Hyr</button>

    <p class="admin-login-alt">
      <a href="adminregister.php">Nuk ke admin? Regjistro admin të ri</a><br><br>
      <a href="../welcome.php">← Kthehu te faqja kryesore</a>
    </p>
  </form>
</div>

</body>
</html>
