<?php
require_once __DIR__ . '/config.php';

$raw   = file_get_contents(DATA_FILE);
$data  = json_decode($raw, true);
$photos = $data['photos'] ?? [];

// Alle Kategorien sammeln
$categories = ['Alle'];
foreach ($photos as $p) {
    $cat = $p['category'] ?? '';
    if ($cat && !in_array($cat, $categories)) {
        $categories[] = $cat;
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(SITE_TITLE) ?></title>
    <meta name="description" content="<?= htmlspecialchars(SITE_SUBTITLE) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ── CURSOR ── -->
<div class="cursor" id="cursor"></div>
<div class="cursor-follower" id="cursorFollower"></div>

<!-- ── NAVIGATION ── -->
<nav class="nav" id="nav">
    <div class="nav-inner">
        <a href="index.php" class="nav-logo">
            <span class="logo-text"><?= htmlspecialchars(SITE_TITLE) ?></span>
        </a>
        <div class="nav-actions">
            <a href="admin.php" class="nav-btn" title="Fotos hochladen">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Upload</span>
            </a>
        </div>
    </div>
</nav>

<!-- ── HERO ── -->
<header class="hero">
    <div class="hero-bg">
        <div class="hero-orb hero-orb-1"></div>
        <div class="hero-orb hero-orb-2"></div>
        <div class="hero-orb hero-orb-3"></div>
    </div>
    <div class="hero-content">
        <p class="hero-eyebrow">Portfolio</p>
        <h1 class="hero-title">
            <em><?= htmlspecialchars(SITE_TITLE) ?></em>
        </h1>
        <p class="hero-sub"><?= htmlspecialchars(SITE_SUBTITLE) ?></p>
        <div class="hero-stat">
            <span class="stat-num" id="photoCount"><?= count($photos) ?></span>
            <span class="stat-label">Fotos</span>
        </div>
    </div>
    <div class="hero-scroll">
        <span>Scrollen</span>
        <div class="scroll-line"></div>
    </div>
</header>

<!-- ── FILTER ── -->
<?php if (count($categories) > 1): ?>
<section class="filter-bar">
    <div class="filter-inner">
        <?php foreach ($categories as $i => $cat): ?>
        <button
            class="filter-btn <?= $i === 0 ? 'active' : '' ?>"
            data-category="<?= htmlspecialchars($cat) ?>"
        ><?= htmlspecialchars($cat) ?></button>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ── GALLERY ── -->
<main class="gallery-section">
    <div class="gallery-grid" id="galleryGrid">

        <?php if (empty($photos)): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
            </div>
            <h3>Noch keine Fotos</h3>
            <p>Lade deine ersten Fotos über das Admin-Panel hoch.</p>
            <a href="admin.php" class="cta-btn">Jetzt hochladen</a>
        </div>
        <?php else: ?>

        <?php foreach ($photos as $i => $photo): ?>
        <?php
            $src   = htmlspecialchars('photos/'   . $photo['filename']);
            $thumb = htmlspecialchars('thumbnails/' . $photo['filename']);
            $title = htmlspecialchars($photo['title']       ?? '');
            $cat   = htmlspecialchars($photo['category']    ?? '');
            $desc  = htmlspecialchars($photo['description'] ?? '');
            $date  = isset($photo['uploaded_at'])
                     ? date('d.m.Y', strtotime($photo['uploaded_at']))
                     : '';
        ?>
        <article
            class="gallery-item"
            data-category="<?= $cat ?: 'Alle' ?>"
            data-index="<?= $i ?>"
            style="--i:<?= $i ?>"
        >
            <div class="gallery-thumb">
                <img
                    src="<?= $thumb ?>"
                    data-full="<?= $src ?>"
                    alt="<?= $title ?>"
                    loading="lazy"
                    decoding="async"
                >
                <div class="gallery-overlay">
                    <div class="overlay-content">
                        <?php if ($title): ?>
                        <h3 class="overlay-title"><?= $title ?></h3>
                        <?php endif; ?>
                        <?php if ($cat): ?>
                        <span class="overlay-cat"><?= $cat ?></span>
                        <?php endif; ?>
                        <span class="overlay-zoom">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                <line x1="11" y1="8" x2="11" y2="14"/>
                                <line x1="8" y1="11" x2="14" y2="11"/>
                            </svg>
                        </span>
                    </div>
                </div>
            </div>
        </article>
        <?php endforeach; ?>

        <?php endif; ?>
    </div>
</main>

<!-- ── LIGHTBOX ── -->
<div class="lightbox" id="lightbox" aria-hidden="true">
    <div class="lb-backdrop" id="lbBackdrop"></div>
    <div class="lb-container">
        <button class="lb-close" id="lbClose" aria-label="Schließen">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
        <button class="lb-nav lb-prev" id="lbPrev" aria-label="Vorheriges Bild">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
        </button>
        <button class="lb-nav lb-next" id="lbNext" aria-label="Nächstes Bild">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9 18 15 12 9 6"/>
            </svg>
        </button>
        <div class="lb-image-wrap">
            <img src="" alt="" id="lbImg" class="lb-img">
            <div class="lb-loader" id="lbLoader"></div>
        </div>
        <div class="lb-info" id="lbInfo">
            <h3 class="lb-title" id="lbTitle"></h3>
            <div class="lb-meta">
                <span class="lb-cat" id="lbCat"></span>
                <span class="lb-date" id="lbDate"></span>
            </div>
            <p class="lb-desc" id="lbDesc"></p>
        </div>
        <div class="lb-counter">
            <span id="lbCurrent">1</span> / <span id="lbTotal">1</span>
        </div>
    </div>
</div>

<!-- ── FOOTER ── -->
<footer class="footer">
    <div class="footer-inner">
        <p class="footer-logo"><?= htmlspecialchars(SITE_TITLE) ?></p>
        <p class="footer-copy">&copy; <?= date('Y') ?> <?= htmlspecialchars(SITE_TITLE) ?>. Alle Rechte vorbehalten.</p>
    </div>
</footer>

<!-- Photo data für JS -->
<script>
window.GALLERY_DATA = <?= json_encode(array_values($photos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="js/gallery.js"></script>
</body>
</html>
