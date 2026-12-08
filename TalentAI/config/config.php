<?php
/**
 * Application Configuration
 * TalentAI – AI Projects and Services Freelancing Platform
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('APP_NAME', 'TalentAI');
define('APP_FULL_NAME', 'TalentAI – AI Projects and Services Freelancing Platform');
define('APP_ROOT', str_replace('\\', '/', realpath(__DIR__ . '/..')));

// Determine base URL dynamically so links work under XAMPP (/TalentAI) or root dev server (/)
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$baseUrl = '';
if ($docRoot !== '' && strpos(APP_ROOT, $docRoot) === 0) {
    $baseUrl = substr(APP_ROOT, strlen($docRoot));
    $baseUrl = '/' . trim($baseUrl, '/');
    if ($baseUrl === '/') {
        $baseUrl = '';
    }
}
define('BASE_URL', $baseUrl);

// Database configuration (XAMPP MariaDB on this machine uses port 3307; standard XAMPP uses 3306)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_FALLBACK_PORT', '3306');
define('DB_NAME', 'talentai_database');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Upload directories and limits
define('UPLOAD_PROFILE_DIR', APP_ROOT . '/uploads/profiles');
define('UPLOAD_PROJECT_DIR', APP_ROOT . '/uploads/project_files');
define('MAX_PROFILE_IMAGE_BYTES', 2 * 1024 * 1024); // 2 MB
define('MAX_PROJECT_FILE_BYTES', 5 * 1024 * 1024);  // 5 MB

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
