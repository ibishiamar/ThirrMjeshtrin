<?php
require_once __DIR__ . '/../includes/config.php';

$user = currentUser();

$q = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$city = (int)($_GET['city'] ?? 0);

$sql = "SELECT a.*, u.first_name, u.last_name, c.name_sq AS category_name, ci.name_sq AS city_name
        FROM artisan_profiles a
        JOIN users u ON u.id = a.user_id
        LEFT JOIN categories c ON c.id = a.category_id
        LEFT JOIN cities ci ON ci.id = a.city_id
        WHERE u.status = 'active' AND a.is_available = 1";
$params = [];

if ($q !== '') {
    $sql .= " AND (a.title LIKE ? OR a.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR a.company_name LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($category > 0) {
    $sql .= " AND a.category_id = ?";
    $params[] = $category;
}
if ($city > 0) {
    $sql .= " AND a.city_id = ?";
    $params[] = $city;
}

$sql .= " ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artisans = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY id")->fetchAll();
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gjej mjeshtrin e duhur — ThirrMjeshtrin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header>
  <div class="container header-inner">
    <a href="index.php" class="logo">🔧 ThirrMjeshtrin</a>
    <nav>
      <a href="welcome.php">Rreth nesh</a>
      <?php if ($user): ?>
        <?php if ($user['role'] === 'artisan'): ?>
          <a href="dashboard.php">Paneli im</a>
        <?php elseif ($user['role'] === 'admin'): ?>
          <a href="admin.php">Admin</a>
        <?php endif; ?>
        <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
      <?php else: ?>
        <a href="login.php">Kyçu</a>
        <a href="register.php" class="btn btn-primary btn-sm">Regjistrohu</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container">
  <section class="hero">
    <h1>Gjej mjeshtrin e duhur për çdo punë!</h1>
    <p>Elektricist, hidraulik, mekanik apo profesionist tjetër? Gjej ekspertin në qytetin tënd.</p>

    <form method="get" class="search-box">
      <input type="text" name="q" placeholder="Çfarë shërbimi po kërkon?" value="<?= e($q) ?>">
      <select name="city">
        <option value="">Të gjitha qytetet</option>
        <?php foreach ($cities as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $city === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Gjej mjeshtrin</button>
      <div style="grid-column:1/-1; display:flex; gap:10px; align-items:center; margin-top:10px">
        <label style="margin:0; white-space:nowrap">Kategoria:</label>
        <select name="category" style="margin:0">
          <option value="">Të gjitha kategoritë</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $category === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_sq']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </section>

  <section style="padding-bottom: 40px">
    <h2 class="section-title"><?= count($artisans) ?> mjeshtër të gjetur</h2>

    <?php if (empty($artisans)): ?>
      <div class="card" style="text-align:center;padding:40px">
        <p>Nuk u gjet asnjë mjeshtër. Provo filtra të tjerë.</p>
      </div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($artisans as $a): ?>
          <div class="artisan-card">
            <?php if (!empty($a['photo'])): ?>
              <img src="uploads/<?= e($a['photo']) ?>" alt="<?= e($a['title']) ?>" class="photo">
            <?php elseif (!empty($a['logo'])): ?>
              <img src="uploads/<?= e($a['logo']) ?>" alt="<?= e($a['title']) ?>" class="photo" style="object-fit:contain;background:var(--soft);padding:20px">
            <?php else: ?>
              <div class="no-photo">🔧</div>
            <?php endif; ?>
            <div class="body">
              <?php if (!empty($a['company_name'])): ?>
                <p style="font-size:12px; font-weight:700; opacity:.8; text-transform:uppercase; letter-spacing:1px"><?= e($a['company_name']) ?></p>
              <?php endif; ?>
              <h3><?= e($a['title'] ?: $a['profession_title']) ?></h3>
              <p class="meta">👤 <?= e($a['first_name'] . ' ' . $a['last_name']) ?></p>
              <?php if ($a['category_name']): ?><p class="meta">🛠️ <?= e($a['category_name']) ?></p><?php endif; ?>
              <?php if ($a['city_name']): ?><p class="meta">📍 <?= e($a['city_name']) ?></p><?php endif; ?>
              <?php if ($a['price_from']): ?><p class="price"><?= number_format((float)$a['price_from'], 0) ?>+ RSD</p><?php endif; ?>
              <?php if (!empty($a['description'])): ?>
                <p class="desc"><?= e(mb_substr($a['description'], 0, 100)) ?><?= mb_strlen($a['description']) > 100 ? '…' : '' ?></p>
              <?php elseif (!empty($a['bio'])): ?>
                <p class="desc"><?= e(mb_substr($a['bio'], 0, 100)) ?><?= mb_strlen($a['bio']) > 100 ? '…' : '' ?></p>
              <?php endif; ?>
              <?php if (!empty($a['phone'])): ?>
                <a href="tel:<?= e($a['phone']) ?>" class="btn btn-primary btn-sm">📞 <?= e($a['phone']) ?></a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<footer>
  <div class="container">
    © <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!
    <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank">NeexCodee</a></p>
  </div>
</footer>

</body>
</html>