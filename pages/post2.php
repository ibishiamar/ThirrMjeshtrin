<?php
require_once __DIR__ . '/../includes/config.php';

$id = (int)($_GET['id'] ?? 0);
if ($id === 0) { header('Location: welcome.php'); exit; }

$stmt = $pdo->prepare(
    "SELECT a.*, u.first_name, u.last_name, u.email, u.phone AS user_phone,
            c.name_sq AS category_name, ci.name_sq AS city_name
     FROM artisan_profiles a
     JOIN users u ON u.id = a.user_id
     LEFT JOIN categories c ON c.id = a.category_id
     LEFT JOIN cities ci ON ci.id = a.city_id
     WHERE a.id = ? AND u.status = 'active' AND a.is_available = 1"
);
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) { header('Location: welcome.php'); exit; }

$user = currentUser();

$ip_hash = !empty($_SERVER['REMOTE_ADDR']) ? hash('sha256', $_SERVER['REMOTE_ADDR'] . 'thirr_salt') : null;
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$pdo->prepare("INSERT INTO artisan_events (artisan_id, event_type, ip_hash, user_agent) VALUES (?, 'view', ?, ?)")
    ->execute([$id, $ip_hash, $ua]);

$stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name
    FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.artisan_id = ? ORDER BY r.created_at DESC LIMIT 20
");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

$userReview = null;
if ($user) {
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE artisan_id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);
    $userReview = $stmt->fetch();
}

$ratingAvg   = (float)($post['rating_avg'] ?? 0);
$ratingCount = (int)($post['rating_count'] ?? 0);

// ===== GALERIA =====
$stmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY sort_order ASC, id ASC");
$stmt->execute([$id]);
$extraImages = $stmt->fetchAll();

$gallery = [];
$seen = [];

$primaryFile = !empty($post['photo']) ? $post['photo'] : (!empty($post['logo']) ? $post['logo'] : null);
if ($primaryFile) {
    $primarySrc = 'uploads/' . $primaryFile;
    $gallery[] = ['src' => $primarySrc, 'alt' => $post['title'] ?: $post['profession_title']];
    $seen[$primarySrc] = true;
}
foreach ($extraImages as $img) {
    $fname = $img['image_path'] ?? '';
    if ($fname === '') continue;
    $src = 'uploads/' . $fname;
    if (isset($seen[$src])) continue;
    $gallery[] = ['src' => $src, 'alt' => $post['title'] ?: $post['profession_title']];
    $seen[$src] = true;
}
$galleryCount = count($gallery);

$waNumber = '';
if (!empty($post['whatsapp'])) $waNumber = preg_replace('/[^0-9]/', '', $post['whatsapp']);
elseif (!empty($post['phone'])) $waNumber = preg_replace('/[^0-9]/', '', $post['phone']);
if ($waNumber !== '' && substr($waNumber, 0, 3) !== '381' && substr($waNumber, 0, 1) === '0') {
    $waNumber = '381' . substr($waNumber, 1);
}
$waText = urlencode('Përshëndetje! Jam i interesuar për shërbimin tuaj: ' . ($post['title'] ?: $post['profession_title']) . '. A jeni i disponueshëm?');
$waLink = $waNumber ? 'https://wa.me/' . $waNumber . '?text=' . $waText : '';
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($post['title'] ?: $post['profession_title']) ?> — ThirrMjeshtrin</title>
    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
            if (theme === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/post.css?v=2">
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/reviews.css?v=2">
    <link rel="stylesheet" href="assets/css/chatbot.css">
</head>
<body class="post2-page">

<div id="splash-screen" class="splash-screen">
    <div class="splash-content">
        <div class="splash-logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" onerror="this.style.display='none'">
            <h1 class="splash-title">🔧 Thirr<span>Mjeshtrin</span></h1>
        </div>
        <p class="splash-tagline">Një thirrje, një mjeshtër!</p>
        <div class="splash-loader"><div class="splash-dot"></div><div class="splash-dot"></div><div class="splash-dot"></div></div>
        <div class="splash-bar"><div class="splash-bar-fill"></div></div>
    </div>
</div>

<script>
(function () {
    var splashShown = sessionStorage.getItem('postSplashShown');
    var splash = document.getElementById('splash-screen');
    if (!splash) return;
    if (splashShown === 'true') {
        splash.style.display = 'none';
        document.body.classList.remove('splash-active');
    } else {
        document.body.classList.add('splash-active');
        setTimeout(function () {
            splash.classList.add('splash-hide');
            setTimeout(function () {
                splash.style.display = 'none';
                document.body.classList.remove('splash-active');
            }, 600);
            sessionStorage.setItem('postSplashShown', 'true');
        }, 1400);
    }
})();
</script>

<header>
    <div class="container header-inner">
        <a href="welcome.php" class="logo">
            <img src="assets/logo/logobioweb.png" alt="ThirrMjeshtrin" class="header-logo" onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
            <span class="logo-text">🔧 Thirr<span>Mjeshtrin</span></span>
        </a>
        <nav>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'artisan'): ?><a href="dashboard.php">📋 Paneli im</a>
                <?php elseif ($user['role'] === 'admin'): ?><a href="admin.php">⚙️ Admin</a><?php endif; ?>
                <a href="logout.php">Dil (<?= e($user['first_name']) ?>)</a>
            <?php else: ?>
                <a href="welcome.php">Home</a>
                <a href="login.php">Kyçu</a>
                <a href="register.php" class="btn btn-primary btn-sm">Regjistrohu</a>
            <?php endif; ?>
            <button type="button" id="themeToggle" class="theme-toggle"><span class="theme-icon">🌙</span></button>
        </nav>
    </div>
</header>

<main class="container post-main">
    <a href="index.php" class="back-link">← Kthehu te lista</a>

    <article class="post-hero">
        <div class="post-media" id="postGallery">
            <?php if ($galleryCount > 0): ?>
                <div class="gallery-stage">
                    <img id="galleryMain" src="<?= e($gallery[0]['src']) ?>" alt="<?= e($gallery[0]['alt']) ?>" class="gallery-main-img" title="Kliko për ta zmadhuar">
                    <?php if ($galleryCount > 1): ?>
                        <button type="button" class="gallery-nav gallery-prev" id="galleryPrev" aria-label="Foto e mëparshme">‹</button>
                        <button type="button" class="gallery-nav gallery-next" id="galleryNext" aria-label="Foto tjetër">›</button>
                        <span class="gallery-counter" id="galleryCounter">1 / <?= $galleryCount ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($galleryCount > 1): ?>
                    <div class="gallery-thumbs" id="galleryThumbs" role="tablist">
                        <?php foreach ($gallery as $i => $g): ?>
                            <button type="button" class="gallery-thumb <?= $i === 0 ? 'is-active' : '' ?>" data-index="<?= $i ?>" data-src="<?= e($g['src']) ?>" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>">
                                <img src="<?= e($g['src']) ?>" alt="Foto <?= $i + 1 ?>" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-photo">🔧</div>
            <?php endif; ?>
        </div>

        <div class="post-content">
            <?php if (!empty($post['company_name'])): ?><p class="post-company"><?= e($post['company_name']) ?></p><?php endif; ?>
            <h1 class="post-title"><?= e($post['title'] ?: $post['profession_title']) ?></h1>

            <?php if ($ratingCount > 0): ?>
                <div class="rating-summary" style="margin-bottom:8px">
                    <span class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><span class="star <?= $i <= round($ratingAvg) ? 'filled' : '' ?>">★</span><?php endfor; ?></span>
                    <span class="rating-number"><?= number_format($ratingAvg, 1) ?></span>
                    <span class="rating-count">(<?= $ratingCount ?> vlerësime)</span>
                </div>
            <?php endif; ?>

            <div class="meta-list">
                <p class="meta"><span class="meta-icon">👤</span> <?= e(trim($post['first_name'] . ' ' . $post['last_name'])) ?></p>
                <?php if (!empty($post['category_name'])): ?><p class="meta"><span class="meta-icon">🛠️</span> <?= e($post['category_name']) ?></p><?php endif; ?>
                <?php if (!empty($post['city_name'])): ?><p class="meta"><span class="meta-icon">📍</span> <?= e($post['city_name']) ?></p><?php endif; ?>
                <?php if (!empty($post['country'])): ?><p class="meta"><span class="meta-icon">🌍</span> <?= e($post['country']) ?></p><?php endif; ?>
                <?php if (!empty($post['address'])): ?><p class="meta"><span class="meta-icon">🏠</span> <?= e($post['address']) ?></p><?php endif; ?>
            </div>

            <?php if (!empty($post['price_from'])): ?><p class="post-price"><?= number_format((float)$post['price_from'], 0) ?>+ RSD</p><?php endif; ?>

            <div class="contact-actions">
                <?php if (!empty($post['phone'])): ?>
                    <a href="tel:<?= e($post['phone']) ?>" class="btn btn-primary btn-lg post-call-btn" onclick="trackEvent(<?= $id ?>, 'call')">📞 <?= e($post['phone']) ?></a>
                <?php endif; ?>
                <?php if ($waLink): ?>
                    <a href="<?= $waLink ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg" onclick="trackEvent(<?= $id ?>, 'call')">💬 WhatsApp</a>
                <?php endif; ?>
            </div>
            <p class="post-date">Publikua: <?= date('d.m.Y', strtotime($post['created_at'])) ?></p>
        </div>
    </article>

    <?php if (!empty($post['description'])): ?>
    <section class="post-section">
        <h2 class="post-section-title">📝 Përshkrimi i shërbimeve</h2>
        <p class="post-text"><?= nl2br(e($post['description'])) ?></p>
    </section>
    <?php endif; ?>

    <?php if (!empty($post['bio'])): ?>
    <section class="post-section">
        <h2 class="post-section-title">👤 Rreth firmës</h2>
        <p class="post-text"><?= nl2br(e($post['bio'])) ?></p>
    </section>
    <?php endif; ?>

    <section class="reviews-section">
        <div class="reviews-header">
            <h2 class="post-section-title" style="border: none; padding: 0; margin: 0">⭐ Vlerësimet</h2>
            <?php if ($ratingCount > 0): ?>
                <div class="rating-summary">
                    <span class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><span class="star <?= $i <= round($ratingAvg) ? 'filled' : '' ?>">★</span><?php endfor; ?></span>
                    <span class="rating-number"><?= number_format($ratingAvg, 1) ?></span>
                    <span class="rating-count">(<?= $ratingCount ?> vlerësime)</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($_SESSION['review_success'])): ?>
            <div class="alert alert-success toast" data-toast="<?= e($_SESSION['review_success']) ?>">✅ <?= e($_SESSION['review_success']) ?></div>
            <?php unset($_SESSION['review_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['review_error'])): ?>
            <div class="alert alert-error"><?= e($_SESSION['review_error']) ?></div>
            <?php unset($_SESSION['review_error']); ?>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="review-form-card">
                <h3><?= $userReview ? '✏️ Përditëso vlerësimin tënd' : '✍️ Lër një vlerësim' ?></h3>
                <form method="post" action="review_submit.php">
                    <input type="hidden" name="artisan_id" value="<?= $id ?>">
                    <input type="hidden" name="rating" id="rating-input" value="<?= $userReview ? (int)$userReview['rating'] : 0 ?>">
                    <label>Vlerësimi yt</label>
                    <div class="star-picker">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="star" id="star<?= $i ?>" value="<?= $i ?>" <?= ($userReview && (int)$userReview['rating'] === $i) ? 'checked' : '' ?> onchange="document.getElementById('rating-input').value = this.value">
                            <label for="star<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                    <label>Komenti (opsional)</label>
                    <textarea name="comment" rows="4" placeholder="Përshkruaj përvojën tënde..."><?= e($userReview['comment'] ?? '') ?></textarea>
                    <div class="form-actions" style="margin-top:20px; padding-top:20px">
                        <button type="submit" class="btn btn-primary btn-lg">📤 Dërgo vlerësimin</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="review-form-card" style="text-align:center">
                <p style="margin-bottom:16px">Për të lënë një vlerësim, duhet të kyçesh.</p>
                <a href="login.php" class="btn btn-primary">Kyçu</a>
            </div>
        <?php endif; ?>

        <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $r): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="review-user"><span class="review-avatar"><?= e(mb_substr($r['first_name'], 0, 1)) ?></span><span><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span></div>
                        <div style="display:flex; align-items:center; gap:12px">
                            <span class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><span class="star <?= $i <= (int)$r['rating'] ? 'filled' : '' ?>">★</span><?php endfor; ?></span>
                            <span class="review-date"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php if (!empty($r['comment'])): ?><p class="review-text"><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state" style="margin-top:20px"><div class="empty-icon">⭐</div><h3>Nuk ka vlerësime ende</h3><p>Bëhu i pari që lë një vlerësim!</p></div>
        <?php endif; ?>
    </section>

    <div class="post-cta"><a href="welcome.php" class="btn btn-lg">← Kthehu te të gjitha publikimet</a></div>
</main>

<footer>
    <div class="container footer-grid">
        <div><h4>ThirrMjeshtrin</h4><p>Një thirrje, një mjeshtër!</p></div>
        <div><h4>Lidhje</h4><a href="login.php">Kyçu</a><a href="register.php">Regjistrohu</a><a href="welcome.php">Gjej mjeshtër</a></div>
        <div><h4>Qytetet</h4><p>Bujanoc · Preshevë · Medvegjë · Vranjë</p></div>
    </div>
    <div class="footer-bottom">
        <p>© <?= date('Y') ?> ThirrMjeshtrin — Një thirrje, një mjeshtër!</p>
        <p>Made with ❤️ by <a href="https://www.instagram.com/neexcodee/" target="_blank">NeexCodee</a></p>
    </div>
</footer>

<div id="lightbox" class="lightbox" onclick="closeLightbox(event)">
    <span class="lightbox-close" onclick="closeLightbox(event)">×</span>
    <img id="lightboxImg" src="" alt="Foto e zmadhuar">
</div>
<div id="toast-container"></div>

<script src="assets/js/theme.js"></script>
<script>
function openLightbox(src) {
    var lightbox = document.getElementById('lightbox');
    document.getElementById('lightboxImg').src = src;
    lightbox.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeLightbox(e) {
    if (e) e.stopPropagation();
    document.getElementById('lightbox').classList.remove('active');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLightbox(); });

function showToast(message) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast-notification'; toast.textContent = message;
    container.appendChild(toast); setTimeout(function () { toast.classList.add('show'); }, 50);
    setTimeout(function () { toast.classList.remove('show'); setTimeout(function () { toast.remove(); }, 400); }, 3000);
}
document.querySelectorAll('.toast').forEach(function (el) {
    const msg = el.dataset.toast || el.textContent;
    setTimeout(function () { showToast(msg); }, 400); el.remove();
});

function trackEvent(artisanId, eventType) {
    fetch('event_track.php', {
        method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'artisan_id=' + artisanId + '&event_type=' + eventType
    }).catch(function () {});
}

(function () {
    'use strict';
    var gallery = document.getElementById('postGallery');
    if (!gallery) return;
    var mainImg = document.getElementById('galleryMain');
    var counter = document.getElementById('galleryCounter');
    var prevBtn = document.getElementById('galleryPrev');
    var nextBtn = document.getElementById('galleryNext');
    var thumbs  = Array.prototype.slice.call(document.querySelectorAll('.gallery-thumb'));

    var sources = thumbs.length
        ? thumbs.map(function (t) { var img = t.querySelector('img'); return { src: t.dataset.src, alt: img ? img.alt : '' }; })
        : (mainImg ? [{ src: mainImg.src, alt: mainImg.alt }] : []);
    if (!sources.length) return;
    var current = 0;

    function show(index) {
        if (index < 0) index = sources.length - 1;
        if (index >= sources.length) index = 0;
        current = index;
        if (mainImg) { mainImg.src = sources[current].src; mainImg.alt = sources[current].alt; }
        if (counter) counter.textContent = (current + 1) + ' / ' + sources.length;
        thumbs.forEach(function (t, i) {
            var active = i === current;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }
    if (prevBtn) prevBtn.addEventListener('click', function () { show(current - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { show(current + 1); });
    thumbs.forEach(function (t, i) { t.addEventListener('click', function () { show(i); }); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft')  show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });
    var startX = null;
    var stage = gallery.querySelector('.gallery-stage');
    if (stage) {
        stage.addEventListener('touchstart', function (e) { if (e.touches.length === 1) startX = e.touches[0].clientX; }, { passive: true });
        stage.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var diff = e.changedTouches[0].clientX - startX;
            if (Math.abs(diff) > 40) { if (diff < 0) show(current + 1); else show(current - 1); }
            startX = null;
        }, { passive: true });
    }
    if (mainImg) {
        mainImg.addEventListener('click', function (e) { e.preventDefault(); openLightbox(sources[current].src); });
    }
})();
</script>
<script src="assets/js/chatbot.js"></script>
</body>
</html>
