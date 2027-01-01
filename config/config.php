<?php
/**
 * CampusCare - Global Configuration
 * Pengaturan utama aplikasi, base URL otomatis, timezone, dan keamanan session.
 */

declare(strict_types=1);

// Timezone Indonesia Barat
date_default_timezone_set('Asia/Jakarta');

// Identitas Aplikasi
define('APP_NAME', 'CampusCare');
define('APP_TAGLINE', 'Platform Pengaduan Fasilitas Kampus');
define('APP_VERSION', '2.0.0');

// Konfigurasi Database MySQL (XAMPP Default)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'campuscare_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Root Path Filesystem
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB

// Allowed Upload MIME Types
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// Deteksi Base URL otomatis agar aman di localhost/CampusCare atau subdirektori lain
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $appRoot = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);
    $subPath = '';

    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $subPath = substr($appRoot, strlen($docRoot));
    } else {
        $subPath = '/CampusCare';
    }

    $subPath = rtrim($subPath, '/');
    define('BASE_URL', $scheme . '://' . $host . $subPath);
    define('APP_PATH', $subPath);
}

// Konfigurasi Session Aman
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('CAMPUSCARE_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Autoloader sederhana untuk class di folder /classes dan /config
spl_autoload_register(static function (string $className): void {
    $paths = [
        ROOT_PATH . '/config/' . $className . '.php',
        ROOT_PATH . '/classes/' . $className . '.php',
    ];
    foreach ($paths as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Helper fungsi global
require_once ROOT_PATH . '/includes/functions.php';
