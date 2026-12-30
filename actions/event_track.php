<?php
require_once __DIR__ . '/../includes/config.php';

// Regjistron një klikim në mënyrë të sigurt (AJAX / fetch)
header('Content-Type: application/json');

$artisan_id = (int)($_POST['artisan_id'] ?? $_GET['artisan_id'] ?? 0);
$event_type = $_POST['event_type'] ?? $_GET['event_type'] ?? '';

$allowed = ['view', 'call', 'email', 'map'];

if ($artisan_id === 0 || !in_array($event_type, $allowed)) {
    echo json_encode(['ok' => false, 'error' => 'invalid']);
    exit;
}

// Kontrollo që mjeshtri ekziston
$stmt = $pdo->prepare("SELECT id FROM artisan_profiles WHERE id = ?");
$stmt->execute([$artisan_id]);
if (!$stmt->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'not_found']);
    exit;
}

// Shto event-in
$ip_hash = !empty($_SERVER['REMOTE_ADDR']) ? hash('sha256', $_SERVER['REMOTE_ADDR'] . 'thirr_salt') : null;
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

$stmt = $pdo->prepare("INSERT INTO artisan_events (artisan_id, event_type, ip_hash, user_agent) VALUES (?, ?, ?, ?)");
$stmt->execute([$artisan_id, $event_type, $ip_hash, $ua]);

echo json_encode(['ok' => true]);
exit;
?>