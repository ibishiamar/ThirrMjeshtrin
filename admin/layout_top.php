<?php
// Pritet: $pageTitle, $pageEyebrow, $pageHeading, $pageSub, $activeNav, $admin, $headerActions (opsionale)
?>
<!doctype html>
<html lang="sq">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<title><?= e($pageTitle ?? 'Admin') ?> — Admin · ThirrMjeshtrin</title>
<script>
(function () {
  var t = localStorage.getItem('theme') || 'light';
  if (t === 'dark') document.documentElement.classList.add('dark');
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="assets/css/admin.css?v=20">
</head>
<body class="admin-body">

<div class="admin-layout">

  <aside class="admin-sidebar">
    <div class="admin-sidebar-head">
      <div class="admin-brand">
        <img src="../assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="admin-brand-logo">
      </div>
      <button type="button" class="admin-nav-toggle" aria-label="Hap navigimin" aria-expanded="false" aria-controls="adminNav">
        <span></span><span></span><span></span>
      </button>
    </div>

    <nav class="admin-nav" id="adminNav">
      <a href="admin.php"      class="<?= ($activeNav ?? '') === 'dashboard'  ? 'active' : '' ?>">📊 Dashboard</a>
      <a href="users.php"      class="<?= ($activeNav ?? '') === 'users'      ? 'active' : '' ?>">👥 Përdoruesit</a>
      <a href="listings.php"   class="<?= ($activeNav ?? '') === 'listings'   ? 'active' : '' ?>">🔧 Mjeshtrit</a>
      <a href="requests.php"   class="<?= ($activeNav ?? '') === 'requests'   ? 'active' : '' ?>">📨 Kërkesat</a>
      <a href="reviews.php"    class="<?= ($activeNav ?? '') === 'reviews'    ? 'active' : '' ?>">⭐ Vlerësimet</a>
      <a href="categories.php" class="<?= ($activeNav ?? '') === 'categories' ? 'active' : '' ?>">📂 Kategoritë</a>
      <a href="admin.php?settings=1" class="<?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">⚙️ Cilësimet</a>
      <a href="logoutadmin.php">🚪 Dil</a>
      <button type="button" id="themeToggle" class="admin-nav-theme theme-toggle" aria-label="Kalo ne night mode" title="Kalo ne night mode" aria-pressed="false">
        <span class="theme-icon" aria-hidden="true">🌙</span><span class="theme-label">Night mode</span>
      </button>
    </nav>

    <div class="admin-sidebar-footer">
      <div class="admin-mini-profile">
        <div class="admin-mini-avatar"><?= e(mb_strtoupper(mb_substr($admin['first_name'] ?? 'A', 0, 1))) ?></div>
        <div>
          <strong><?= e($admin['first_name'] ?? 'Admin') ?></strong>
          <small>Administrator</small>
        </div>
      </div>
    </div>
  </aside>

  <main class="admin-main">
    <header class="admin-header">
      <div>
        <?php if (!empty($pageEyebrow)): ?>
          <span class="admin-eyebrow"><?= e($pageEyebrow) ?></span>
        <?php endif; ?>
        <h1><?= $pageHeading ?? 'Admin' ?></h1>
        <?php if (!empty($pageSub)): ?>
          <p class="admin-header-sub"><?= e($pageSub) ?></p>
        <?php endif; ?>
      </div>
      <?= $headerActions ?? '' ?>
    </header>
