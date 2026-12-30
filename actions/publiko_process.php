<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();
if (
    !$user ||
    $user['role'] !== 'artisan' ||
    (int)($user['is_verified'] ?? 0) !== 1 ||
    ($user['status'] ?? '') !== 'active'
) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: publiko.php');
    exit;
}

$errors = [];

$title            = trim($_POST['title'] ?? '');
$category_id      = (int)($_POST['category_id'] ?? 0);
$city_id          = (int)($_POST['city_id'] ?? 0);
$company_name     = trim($_POST['company_name'] ?? '');
$profession_title = trim($_POST['profession_title'] ?? '');
$description      = trim($_POST['description'] ?? '');
$price_from       = trim($_POST['price_from'] ?? '');
$phone            = trim($_POST['phone'] ?? '');

if (strlen($title) < 5 || strlen($title) > 120)  $errors[] = 'Titulli duhet 5–120 karaktere.';
if ($category_id <= 0)                           $errors[] = 'Zgjedh kategorinë.';
if ($city_id <= 0)                               $errors[] = 'Zgjedh qytetin.';
if (strlen($description) < 30)                   $errors[] = 'Përshkrimi duhet të paktën 30 karaktere.';
$digits = preg_replace('/\D+/', '', $phone);
if (strlen($digits) < 8 || strlen($digits) > 15) $errors[] = 'Numri i telefonit nuk është valid.';

$priceVal = $price_from === '' ? null : (float)$price_from;
if ($priceVal !== null && $priceVal < 0)         $errors[] = 'Çmimi nuk mund të jetë negativ.';

// FOTOT
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$files = $_FILES['photos'] ?? null;
$savedFiles = [];

if ($files && !empty($files['name'][0])) {
    $count = count($files['name']);
    if ($count > 10) $errors[] = 'Maksimumi 10 fotografi.';
    for ($i = 0; $i < $count && $i < 10; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($files['size'][$i] > 5 * 1024 * 1024) { $errors[] = 'Foto ' . ($i + 1) . ' është mbi 5 MB.'; continue; }
        $type = mime_content_type($files['tmp_name'][$i]);
        if (!isset($allowed[$type])) { $errors[] = 'Formati i fotos ' . ($i + 1) . ' nuk mbështetet.'; continue; }
        $ext  = $allowed[$type];
        $name = 'listing_' . $user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $name)) {
            $savedFiles[] = $name;
        }
    }
}

if ($errors) {
    $_SESSION['publiko_errors'] = $errors;
    $_SESSION['publiko_old']    = $_POST;
    header('Location: publiko.php'); exit;
}

try {
    $pdo->beginTransaction();

    $exists = $pdo->prepare("SELECT id FROM artisan_profiles WHERE user_id = ? LIMIT 1");
    $exists->execute([$user['id']]);
    $profileId = (int)$exists->fetchColumn();

    $mainPhoto = $savedFiles[0] ?? null;

    if ($profileId) {
        $sql = "UPDATE artisan_profiles
                SET title = ?, description = ?, category_id = ?, city_id = ?,
                    phone = ?, company_name = ?, profession_title = ?,
                    price_from = ?, is_available = 1";
        $params = [$title, $description, $category_id, $city_id, $phone, $company_name, $profession_title, $priceVal];
        if ($mainPhoto) { $sql .= ", photo = ?"; $params[] = $mainPhoto; }
        $sql .= " WHERE id = ?"; $params[] = $profileId;
        $pdo->prepare($sql)->execute($params);
    } else {
        $slug = 'mjeshtri-' . $user['id'] . '-' . time() . '-' . bin2hex(random_bytes(3));
        $stmt = $pdo->prepare("
            INSERT INTO artisan_profiles
                (user_id, slug, title, description, category_id, city_id, phone, company_name,
                 profession_title, price_from, photo, is_available, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([
            $user['id'], $slug, $title, $description, $category_id, $city_id,
            $phone, $company_name, $profession_title, $priceVal, $mainPhoto
        ]);
        $profileId = (int)$pdo->lastInsertId();
    }

    if (!empty($savedFiles)) {
        $pdo->prepare("DELETE FROM listing_images WHERE listing_id = ?")->execute([$profileId]);
        $insImg = $pdo->prepare("
            INSERT INTO listing_images (listing_id, image_path, is_primary, sort_order, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        foreach ($savedFiles as $idx => $fname) {
            $insImg->execute([$profileId, $fname, $idx === 0 ? 1 : 0, $idx]);
        }
    }

    $pdo->commit();
    $_SESSION['publication_success'] = true;
    header('Location: dashboard.php'); exit;

} catch (Throwable $e) {
    $pdo->rollBack();
    $_SESSION['publiko_errors'] = ['Gabim gjatë ruajtjes: ' . $e->getMessage()];
    $_SESSION['publiko_old']    = $_POST;
    header('Location: publiko.php'); exit;
}