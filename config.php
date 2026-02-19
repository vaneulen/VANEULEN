<?php
// =============================================
//  KONFIGURATION – Hier deine Einstellungen
// =============================================

// Admin-Passwort (bitte ändern!)
define('ADMIN_PASSWORD', 'meinPasswort123');

// Pfade
define('UPLOAD_DIR',   __DIR__ . '/photos/');
define('THUMB_DIR',    __DIR__ . '/thumbnails/');
define('DATA_FILE',    __DIR__ . '/data/photos.json');

// Upload-Limits
define('MAX_FILE_SIZE', 20 * 1024 * 1024);  // 20 MB
define('THUMB_WIDTH',  600);
define('THUMB_HEIGHT', 600);

// Erlaubte Dateitypen
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif']);

// Seitentitel & Untertitel (wird auf der Galerie angezeigt)
define('SITE_TITLE',    'VANEULEN');
define('SITE_SUBTITLE', 'Photography & Visual Arts');
