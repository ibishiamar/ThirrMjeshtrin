<?php
require_once __DIR__ . '/../includes/config.php';

// Keep old bookmarks working and route each role to its current dashboard.
if (currentAdmin()) {
    header('Location: admin.php', true, 302);
    exit;
}

$user = currentUser();
if ($user && $user['role'] === 'artisan') {
    header('Location: ../dashboard.php', true, 302);
    exit;
}

if ($user) {
    header('Location: ../welcome.php', true, 302);
    exit;
}

header('Location: adminlogin.php', true, 302);
exit;
