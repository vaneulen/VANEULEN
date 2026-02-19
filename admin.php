<?php
session_start();
require_once __DIR__ . '/config.php';

$error   = '';
$success = '';

// ── Logout ──
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// ── Login ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $error = 'Falsches Passwort.';
}

$loggedIn = !empty($_SESSION['admin']);

// ── Foto löschen ──
if ($loggedIn && isset($_GET['delete'])) {
    $filename = basename($_GET['delete']);
    $data     = json_decode(file_get_contents(DATA_FILE), true);
    $data['photos'] = array_values(array_filter(
        $data['photos'],
        fn($p) => $p['filename'] !== $filename
    ));
    file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    @unlink(UPLOAD_DIR . $filename);
    @unlink(THUMB_DIR  . $filename);
    header('Location: admin.php?deleted=1');
    exit;
}

// ── Foto-Liste laden ──
$data   = json_decode(file_get_contents(DATA_FILE), true);
$photos = array_reverse($data['photos'] ?? []);
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – <?= htmlspecialchars(SITE_TITLE) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body class="admin-body">

<?php if (!$loggedIn): ?>
<!-- ── LOGIN ── -->
<div class="login-page">
    <div class="login-card">
        <div class="login-logo"><?= htmlspecialchars(SITE_TITLE) ?></div>
        <h2>Admin-Bereich</h2>
        <p class="login-sub">Bitte melde dich an, um Fotos zu verwalten.</p>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="login-form">
            <div class="field">
                <label for="password">Passwort</label>
                <input type="password" id="password" name="password" placeholder="••••••••" autofocus required>
            </div>
            <button type="submit" class="submit-btn">Anmelden</button>
        </form>
        <a href="index.php" class="back-link">← Zurück zur Galerie</a>
    </div>
</div>

<?php else: ?>
<!-- ── ADMIN PANEL ── -->
<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-logo"><?= htmlspecialchars(SITE_TITLE) ?></div>
        <nav class="sidebar-nav">
            <a href="admin.php" class="sidebar-link active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Galerie
            </a>
            <a href="index.php" class="sidebar-link" target="_blank">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                Website ansehen
            </a>
        </nav>
        <a href="admin.php?logout=1" class="sidebar-logout">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Abmelden
        </a>
    </aside>

    <!-- Main -->
    <main class="admin-main">
        <div class="admin-header">
            <h1>Fotos verwalten</h1>
            <span class="photo-badge"><?= count($data['photos'] ?? []) ?> Fotos</span>
        </div>

        <!-- Alerts -->
        <?php if (isset($_GET['uploaded'])): ?>
        <div class="alert alert-success">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            <?= (int)$_GET['uploaded'] ?> Foto(s) erfolgreich hochgeladen!
        </div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Foto wurde gelöscht.
        </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= htmlspecialchars(urldecode($_GET['error'])) ?>
        </div>
        <?php endif; ?>

        <!-- Upload-Bereich -->
        <section class="upload-section">
            <h2>Neue Fotos hochladen</h2>
            <form
                id="uploadForm"
                action="upload.php"
                method="POST"
                enctype="multipart/form-data"
            >
                <!-- Drag & Drop Zone -->
                <div class="drop-zone" id="dropZone">
                    <div class="drop-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                    </div>
                    <p class="drop-text">Dateien hier ablegen oder <label for="fileInput" class="file-label">auswählen</label></p>
                    <p class="drop-hint">JPEG, PNG, WebP, AVIF — bis zu 20 MB je Datei</p>
                    <input type="file" id="fileInput" name="photos[]" multiple accept="image/*" style="display:none">
                </div>

                <!-- Vorschau -->
                <div class="preview-grid" id="previewGrid"></div>

                <!-- Metadaten -->
                <div class="meta-fields" id="metaFields" style="display:none">
                    <div class="field-row">
                        <div class="field">
                            <label>Titel (optional)</label>
                            <input type="text" name="title" placeholder="z. B. Sonnenuntergang am Rhein">
                        </div>
                        <div class="field">
                            <label>Kategorie (optional)</label>
                            <input type="text" name="category" placeholder="z. B. Natur, Stadt, Portrait">
                        </div>
                    </div>
                    <div class="field">
                        <label>Beschreibung (optional)</label>
                        <textarea name="description" rows="3" placeholder="Kurze Beschreibung…"></textarea>
                    </div>
                </div>

                <div class="upload-actions" id="uploadActions" style="display:none">
                    <button type="button" class="btn-secondary" id="clearBtn">Zurücksetzen</button>
                    <button type="submit" class="btn-primary" id="submitBtn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        Hochladen
                    </button>
                </div>

                <!-- Progress -->
                <div class="upload-progress" id="uploadProgress" style="display:none">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <span id="progressText">Wird hochgeladen…</span>
                </div>
            </form>
        </section>

        <!-- Foto-Liste -->
        <section class="photos-section">
            <h2>Alle Fotos <span class="count-badge"><?= count($photos) ?></span></h2>
            <?php if (empty($photos)): ?>
            <div class="no-photos">
                <p>Noch keine Fotos vorhanden. Lade dein erstes Foto hoch!</p>
            </div>
            <?php else: ?>
            <div class="admin-grid">
                <?php foreach ($photos as $photo): ?>
                <?php
                    $thumb = 'thumbnails/' . htmlspecialchars($photo['filename']);
                    $title = htmlspecialchars($photo['title']    ?? $photo['filename']);
                    $cat   = htmlspecialchars($photo['category'] ?? '');
                    $date  = isset($photo['uploaded_at'])
                             ? date('d.m.Y · H:i', strtotime($photo['uploaded_at']))
                             : '';
                ?>
                <div class="admin-photo-card">
                    <div class="admin-thumb">
                        <img src="<?= $thumb ?>" alt="<?= $title ?>" loading="lazy">
                    </div>
                    <div class="admin-photo-info">
                        <p class="admin-photo-title"><?= $title ?></p>
                        <?php if ($cat): ?>
                        <span class="admin-cat-badge"><?= $cat ?></span>
                        <?php endif; ?>
                        <?php if ($date): ?>
                        <p class="admin-photo-date"><?= $date ?></p>
                        <?php endif; ?>
                    </div>
                    <a
                        href="admin.php?delete=<?= urlencode($photo['filename']) ?>"
                        class="admin-delete"
                        onclick="return confirm('Foto wirklich löschen?')"
                        title="Löschen"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                            <path d="M10 11v6M14 11v6"/>
                            <path d="M9 6V4h6v2"/>
                        </svg>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

    </main>
</div>
<?php endif; ?>

<script src="js/admin.js"></script>
</body>
</html>
