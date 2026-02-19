# VANEULEN – Modern Photo Gallery

Eine hochmoderne, vollständig responsive PHP-Fotogalerie.

## Features

- Modernes Dark-UI mit Glassmorphism und Animationen
- Masonry-Grid mit Lightbox & Swipe-Unterstützung
- Passwortgeschützter Admin-Bereich
- Drag & Drop Upload mit Fortschrittsanzeige
- Automatische Thumbnail-Generierung (PHP GD)
- Kategorien & Filterung
- Vollständig mobiloptimiert

## Setup

### 1. Dateien hochladen

Alle Dateien auf deinen PHP-fähigen Webserver hochladen (per FTP oder Git).

### 2. Schreibrechte setzen

```bash
chmod 755 photos/ thumbnails/ data/
chmod 644 data/photos.json
```

### 3. Passwort ändern

In `config.php` das Admin-Passwort anpassen:

```php
define('ADMIN_PASSWORD', 'deinSicheresPasswort');
```

### 4. Seitentitel anpassen

Ebenfalls in `config.php`:

```php
define('SITE_TITLE',    'DEIN NAME');
define('SITE_SUBTITLE', 'Photography & Visual Arts');
```

## Nutzung

| URL           | Funktion                              |
|---------------|---------------------------------------|
| `/index.php`  | Öffentliche Galerie                   |
| `/admin.php`  | Admin-Login & Foto-Verwaltung         |

## Anforderungen

- PHP 8.0+
- PHP-GD Erweiterung (für Thumbnails)
- Apache mit mod_rewrite (optional)
