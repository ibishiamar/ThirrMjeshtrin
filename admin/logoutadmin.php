<?php
require __DIR__ . '/../config.php';

// Fshi vetëm sesionin e adminit
unset($_SESSION['admin_id'], $_SESSION['admin_role'], $_SESSION['admin_name']);

// Nëse s'ka mbetur user_id, shkatërro sesionin plotësisht
if (empty($_SESSION['user_id'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
}

header('Location: adminlogin.php');
exit;