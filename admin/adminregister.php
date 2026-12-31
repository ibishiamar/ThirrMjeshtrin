<?php
require __DIR__ . '/../config.php';

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$isFirstAdmin = ($adminCount === 0);

// Vetëm admini i kyçur ose bootstrap-i i parë mund të regjistrojë adminë
if (!$isFirstAdmin && !currentAdmin()) {
    header('Location: adminlogin.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    if ($first === '' || $last === '' || $email === '' || $pass === '') {
        $error = 'Plotëso të gjitha fushat e detyrueshme.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email i pavlefshëm.';
    } elseif (strlen($pass) < 6) {
        $error = 'Fjalëkalimi duhet të paktën 6 karaktere.';
    } elseif ($pass !== $pass2) {
        $error = 'Fjalëkalimet nuk përputhen.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Ky email është regjistruar tashmë.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_verified, status, email_verified_at)
                    VALUES (?, ?, ?, '', ?, 'admin', 1, 'active', NOW())
                ");
                $stmt->execute([$first, $last, $email, password_hash($pass, PASSWORD_BCRYPT)]);

                if ($isFirstAdmin) {
                    $newId = (int)$pdo->lastInsertId();
                    session_regenerate_id(true);
                    $_SESSION['admin_id']   = $newId;
                    $_SESSION['admin_role'] = 'admin';
                    $_SESSION['admin_name'] = $first . ' ' . $last;
                    header('Location: admin.php');
                    exit;
                }

                $success = 'Admini i ri u krijua me sukses!';
            } catch (Throwable $e) {
                $error = 'Gabim gjatë regjistrimit: ' . $e->getMessage();
            }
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
<title>Regjistro Admin — ThirrMjeshtrin</title>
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
      <span>🛡️</span>
      <h1><?= $isFirstAdmin ? 'Krijo Adminin e Parë' : 'Regjistro Admin të Ri' ?></h1>
    </div>
    <p class="admin-login-sub">
      <?= $isFirstAdmin
          ? 'Nuk ekziston asnjë admin. Krijo llogarinë e parë të administratorit.'
          : 'Krijo një llogari të re me privilegje admini.' ?>
    </p>

    <?php if ($error): ?>
      <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="admin-alert">✅ <?= e($success) ?></div>
    <?php endif; ?>

    <div class="admin-field">
      <label for="first_name">Emër</label>
      <input id="first_name" type="text" name="first_name" required
             value="<?= e($_POST['first_name'] ?? '') ?>">
    </div>
    <div class="admin-field">
      <label for="last_name">Mbiemër</label>
      <input id="last_name" type="text" name="last_name" required
             value="<?= e($_POST['last_name'] ?? '') ?>">
    </div>
    <div class="admin-field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" required
             value="<?= e($_POST['email'] ?? '') ?>">
    </div>
    <div class="admin-field">
      <label for="password">Fjalëkalimi</label>
      <input id="password" type="password" name="password" required minlength="6">
    </div>
    <div class="admin-field">
      <label for="password_confirm">Konfirmo fjalëkalimin</label>
      <input id="password_confirm" type="password" name="password_confirm" required minlength="6">
    </div>

    <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">🚀 Krijo Admin</button>

    <p class="admin-login-alt">
      <a href="adminlogin.php">Ke llogari admin? Kyçu</a><br><br>
      <a href="../welcome.php">← Kthehu te faqja kryesore</a>
    </p>
  </form>
</div>

</body>
</html>
