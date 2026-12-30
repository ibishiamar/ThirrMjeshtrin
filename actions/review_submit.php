<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();
if (!$user) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: welcome.php');
    exit;
}

$artisan_id = (int)($_POST['artisan_id'] ?? 0);
$rating     = (int)($_POST['rating'] ?? 0);
$comment    = trim($_POST['comment'] ?? '');

if ($artisan_id === 0 || $rating < 1 || $rating > 5) {
    $_SESSION['review_error'] = 'Vlerësim i pavlefshëm.';
    header('Location: post.php?id=' . $artisan_id);
    exit;
}

// Kontrollo që mjeshtri ekziston
$stmt = $pdo->prepare("SELECT id FROM artisan_profiles WHERE id = ?");
$stmt->execute([$artisan_id]);
if (!$stmt->fetch()) {
    $_SESSION['review_error'] = 'Mjeshtri nuk ekziston.';
    header('Location: welcome.php');
    exit;
}
    
// Kontrollo nëse përdoruesi ka vlerësuar tashmë
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE artisan_id = ? AND user_id = ?");
$stmt->execute([$artisan_id, $user['id']]);
$existing = $stmt->fetch();

if ($existing) {
    $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
    $stmt->execute([$rating, $comment, $existing['id']]);
    $_SESSION['review_success'] = 'Vlerësimi u përditësua me sukses!';
} else {
    $stmt = $pdo->prepare("INSERT INTO reviews (artisan_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$artisan_id, $user['id'], $rating, $comment]);
    $_SESSION['review_success'] = 'Faleminderit për vlerësimin tënd!';
}

// Përditëso mesataren në artisan_profiles
$stmt = $pdo->prepare("
    UPDATE artisan_profiles
    SET rating_avg = (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE artisan_id = ?),
        rating_count = (SELECT COUNT(*) FROM reviews WHERE artisan_id = ?)
    WHERE id = ?
");
$stmt->execute([$artisan_id, $artisan_id, $artisan_id]);

header('Location: post.php?id=' . $artisan_id);
exit;
?>