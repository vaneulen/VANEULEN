<?php
session_start();
require_once __DIR__ . '/config.php';

// Nur angemeldete Admins
if (empty($_SESSION['admin'])) {
    http_response_code(403);
    header('Location: admin.php');
    exit;
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin.php');
}

$title       = trim($_POST['title']       ?? '');
$category    = trim($_POST['category']    ?? '');
$description = trim($_POST['description'] ?? '');

$uploaded = 0;
$errors   = [];

if (empty($_FILES['photos']['name'][0])) {
    redirect('admin.php?error=' . urlencode('Keine Dateien ausgewählt.'));
}

foreach ($_FILES['photos']['error'] as $i => $err) {
    if ($err !== UPLOAD_ERR_OK) {
        $errors[] = 'Datei ' . ($i + 1) . ': Upload-Fehler Code ' . $err;
        continue;
    }

    $tmpPath  = $_FILES['photos']['tmp_name'][$i];
    $origName = $_FILES['photos']['name'][$i];
    $mime     = mime_content_type($tmpPath);

    if (!in_array($mime, ALLOWED_TYPES)) {
        $errors[] = htmlspecialchars($origName) . ': Nicht erlaubter Dateityp.';
        continue;
    }

    if ($_FILES['photos']['size'][$i] > MAX_FILE_SIZE) {
        $errors[] = htmlspecialchars($origName) . ': Datei zu groß (max. 20 MB).';
        continue;
    }

    // Sicherer eindeutiger Dateiname
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $ext      = in_array($ext, ['jpg','jpeg','png','gif','webp','avif']) ? $ext : 'jpg';
    $filename = uniqid('img_', true) . '.' . $ext;

    $destPath  = UPLOAD_DIR  . $filename;
    $thumbPath = THUMB_DIR   . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        $errors[] = htmlspecialchars($origName) . ': Konnte nicht gespeichert werden.';
        continue;
    }

    // Thumbnail erstellen
    createThumbnail($destPath, $thumbPath, $mime);

    // Metadaten speichern
    $data = json_decode(file_get_contents(DATA_FILE), true);
    $data['photos'][] = [
        'filename'    => $filename,
        'title'       => $title ?: pathinfo($origName, PATHINFO_FILENAME),
        'category'    => $category,
        'description' => $description,
        'uploaded_at' => date('Y-m-d H:i:s'),
    ];
    file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $uploaded++;
}

if ($errors) {
    $msg = implode(' | ', $errors);
    redirect('admin.php?error=' . urlencode($msg));
}

redirect('admin.php?uploaded=' . $uploaded);

// ── Thumbnail-Funktion ──────────────────────────────────────────────────────
function createThumbnail(string $src, string $dest, string $mime): void {
    if (!function_exists('imagecreatefromjpeg')) {
        // GD nicht verfügbar → Original als Thumbnail verwenden
        copy($src, $dest);
        return;
    }

    $image = match ($mime) {
        'image/jpeg'            => @imagecreatefromjpeg($src),
        'image/png'             => @imagecreatefrompng($src),
        'image/gif'             => @imagecreatefromgif($src),
        'image/webp'            => @imagecreatefromwebp($src),
        default                 => null,
    };

    if (!$image) {
        copy($src, $dest);
        return;
    }

    // EXIF-Rotation korrigieren (nur JPEG)
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $orientation = $exif['Orientation'] ?? 1;
        $image = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }

    $origW = imagesx($image);
    $origH = imagesy($image);
    $maxW  = THUMB_WIDTH;
    $maxH  = THUMB_HEIGHT;

    $ratio = min($maxW / $origW, $maxH / $origH, 1.0);
    $newW  = (int) round($origW * $ratio);
    $newH  = (int) round($origH * $ratio);

    $thumb = imagecreatetruecolor($newW, $newH);

    // Transparenz für PNG
    if ($mime === 'image/png') {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $newW, $newH, $transparent);
    }

    imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    match ($mime) {
        'image/jpeg'            => imagejpeg($thumb, $dest, 85),
        'image/png'             => imagepng($thumb, $dest, 8),
        'image/gif'             => imagegif($thumb, $dest),
        'image/webp'            => imagewebp($thumb, $dest, 85),
        default                 => imagejpeg($thumb, $dest, 85),
    };

    imagedestroy($image);
    imagedestroy($thumb);
}
