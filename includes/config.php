<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'thirr_mjeshtrin');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '/ThirrMjeshtrin');

function appUrl(string $path = ''): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . BASE_URL . '/' . ltrim($path, '/');
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Gabim i lidhjes me databazën: ' . $e->getMessage());
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function requireValidCsrfToken(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Kërkesë e pavlefshme. Rifresko faqen dhe provo përsëri.');
    }
}

/* ============================================================
   PËRDORUESI NORMAL (client / artisan)
   ============================================================ */
function currentUser(): ?array {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;

    $stmt = $pdo->prepare("
        SELECT id, first_name, last_name, email, phone, password_hash, role,
               is_verified, company_name, company_id, status, created_at
        FROM users WHERE id = ?
    ");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function requireLoginOrWelcome(): void {
    if (!currentUser()) {
        header('Location: welcome.php');
        exit;
    }
}

/* ============================================================
   ADMINI (sesion i ndarë — nuk prek user_id)
   ============================================================ */
function currentAdmin(): ?array {
    global $pdo;
    if (empty($_SESSION['admin_id'])) return null;

    $stmt = $pdo->prepare("
        SELECT id, first_name, last_name, email, phone, role,
               is_verified, status, created_at
        FROM users
        WHERE id = ? AND role = 'admin'
        LIMIT 1
    ");
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    return $admin ?: null;
}

function requireAdmin(): array {
    $admin = currentAdmin();
    if (!$admin) {
        header('Location: adminlogin.php');
        exit;
    }
    return $admin;
}

$localConfig = dirname(__DIR__) . '/config-local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}
