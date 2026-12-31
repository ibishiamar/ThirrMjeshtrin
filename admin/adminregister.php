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
<link rel="stylesheet" href="assets/css/admin-register.css?v=1">
<link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body class="admin-login-body admin-register-body">

<main class="admin-register-wrap">
  <section class="admin-register-card">
    <header class="admin-register-hero">
      <div class="admin-register-mark" aria-hidden="true">🛡️</div>
      <span class="admin-register-kicker"><?= $isFirstAdmin ? 'CONFIGURIMI FILLESTAR' : 'EKIPI I ADMINISTRIMIT' ?></span>
      <h1><?= $isFirstAdmin ? 'Krijo adminin e parë' : 'Shto administrator' ?></h1>
      <p><?= $isFirstAdmin
          ? 'Krijo llogarinë e parë për të menaxhuar platformën ThirrMjeshtrin.'
          : 'Krijo një llogari të re administratori për ekipin tënd.' ?></p>
    </header>

    <form method="post" class="admin-register-form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

    <?php if ($error): ?>
      <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="admin-alert admin-alert-success" role="status">✅ <?= e($success) ?></div>
    <?php endif; ?>

    <div class="admin-register-name-grid">
      <div class="admin-field">
        <label for="first_name">Emri <span class="req">*</span></label>
        <input id="first_name" type="text" name="first_name" required autocomplete="given-name"
               value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="Emri">
      </div>
      <div class="admin-field">
        <label for="last_name">Mbiemri <span class="req">*</span></label>
        <input id="last_name" type="text" name="last_name" required autocomplete="family-name"
               value="<?= e($_POST['last_name'] ?? '') ?>" placeholder="Mbiemri">
      </div>
    </div>

    <div class="admin-field">
      <label for="email">Adresa e emailit <span class="req">*</span></label>
      <input id="email" type="email" name="email" required autocomplete="email"
             value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@shembull.com">
    </div>

    <div class="admin-register-password-grid">
      <div class="admin-field">
        <label for="password">Fjalëkalimi <span class="req">*</span></label>
        <div class="admin-register-password-wrap">
          <input id="password" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="Të paktën 6 karaktere">
          <button type="button" class="admin-register-password-toggle" data-password-target="password" aria-label="Shfaq fjalëkalimin">Shfaq</button>
        </div>
      </div>
      <div class="admin-field">
        <label for="password_confirm">Konfirmo fjalëkalimin <span class="req">*</span></label>
        <div class="admin-register-password-wrap">
          <input id="password_confirm" type="password" name="password_confirm" required minlength="6" autocomplete="new-password" placeholder="Shkruaje përsëri">
          <button type="button" class="admin-register-password-toggle" data-password-target="password_confirm" aria-label="Shfaq konfirmimin e fjalëkalimit">Shfaq</button>
        </div>
      </div>
    </div>

    <div class="admin-register-security-note">
      <span aria-hidden="true">🔒</span>
      <p>Përdor një fjalëkalim të fortë dhe mos e ndaj me persona të tjerë.</p>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary admin-btn-block admin-register-submit">
      <span><?= $isFirstAdmin ? 'Krijo llogarinë admin' : 'Krijo administratorin' ?></span><span aria-hidden="true">→</span>
    </button>

    </form>
    <footer class="admin-register-footer">
      <a href="adminlogin.php">Ke llogari admin? <strong>Kyçu</strong></a>
      <a href="../welcome.php">← Kthehu te faqja kryesore</a>
    </footer>
  </section>
</main>

<script>
document.querySelectorAll('.admin-register-password-toggle').forEach(function (button) {
  button.addEventListener('click', function () {
    var input = document.getElementById(button.dataset.passwordTarget);
    if (!input) return;
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Fshih' : 'Shfaq';
    button.setAttribute('aria-label', show ? 'Fshih fjalëkalimin' : 'Shfaq fjalëkalimin');
  });
});
</script>

</body>
</html>
