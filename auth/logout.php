<?php
require_once __DIR__ . '/../includes/config.php';

// Fshi vetëm sesionin e përdoruesit normal (client/artisan)
unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);

// Nëse s'ka mbetur admin_id, shkatërro sesionin plotësisht
if (empty($_SESSION['admin_id'])) {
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

header('Location: welcome.php');
exit;