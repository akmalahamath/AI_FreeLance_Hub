<?php
/**
 * NexAI Application Constants & Core UI/Formatting Helpers
 */

if (!defined('APP_NAME'))    define('APP_NAME', 'NexAI');
if (!defined('APP_TAGLINE')) define('APP_TAGLINE', 'AI Projects & Services Freelancing Platform');

/**
 * Compute dynamic base URL for XAMPP subfolder or root virtual host.
 */
function base_url(string $path = ''): string
{
    static $rootUrl = null;

    if ($rootUrl === null) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https://' : 'http://';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        $subDir = '';
        if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
            $subDir = trim(substr($appRoot, strlen($docRoot)), '/');
        }
        $rootUrl = $scheme . $host . ($subDir !== '' ? '/' . $subDir : '');
    }

    $clean = ltrim($path, '/');
    return $clean !== '' ? $rootUrl . '/' . $clean : $rootUrl;
}

function asset_url(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

/**
 * XSS-safe HTML output helper.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper (internal relative paths resolved via base_url).
 */
function redirect(string $path): void
{
    if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
        $path = base_url($path);
    }
    header('Location: ' . $path);
    exit;
}

/**
 * Flash notifications stored in session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash_messages(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $msgs = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $msgs;
}

function format_currency(float|int|string|null $amount): string
{
    return '$' . number_format((float) ($amount ?? 0), 2);
}

function format_date(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return 'N/A';
    }
    try {
        $dt = new DateTime($dateStr);
        return $withTime ? $dt->format('M d, Y · g:i A') : $dt->format('M d, Y');
    } catch (Exception) {
        return $dateStr;
    }
}

function status_badge(string $status): string
{
    $upper = strtoupper(trim($status));
    $variant = match ($upper) {
        'OPEN', 'ACTIVE', 'COMPLETED', 'ACCEPTED', 'AVAILABLE' => 'badge-success',
        'IN_PROGRESS', 'ASSIGNED', 'SUBMITTED', 'BUSY'         => 'badge-primary',
        'PENDING', 'ON_HOLD'                                   => 'badge-warning',
        'REJECTED', 'CANCELLED', 'SUSPENDED', 'FAILED', 'DISABLED', 'UNAVAILABLE' => 'badge-danger',
        'WITHDRAWN', 'REFUNDED'                                => 'badge-neutral',
        default                                                => 'badge-neutral',
    };
    $label = ucwords(strtolower(str_replace('_', ' ', $upper)));
    return '<span class="badge ' . $variant . '">' . e($label) . '</span>';
}

/**
 * Render clean inline SVG icons (zero external icon library dependency).
 */
function icon(string $name, int $size = 18): string
{
    $paths = [
        'cpu'       => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
        'grid'      => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'dollar'    => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'spark'     => '<path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8z"/>',
        'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'arrow'     => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
    ];
    $inner = $paths[$name] ?? $paths['spark'];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

/**
 * Validate and store uploaded files safely (profile images or project specs).
 *
 * @return array{ok:bool, path:?string, error:?string}
 */
function handle_file_upload(array $file, string $subFolder, array $allowedMimes, int $maxBytes = 3145728): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'File upload failed with error code ' . (int) $file['error'] . '.'];
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'path' => null, 'error' => 'Uploaded file exceeds the ' . round($maxBytes / 1048576, 1) . ' MB limit.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Unsupported file format (' . e((string) $mime) . ').'];
    }

    $ext      = $allowedMimes[$mime];
    $safeName = bin2hex(random_bytes(12)) . '.' . $ext;
    $destDir  = __DIR__ . '/../uploads/' . trim($subFolder, '/');

    if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not prepare upload directory.'];
    }

    $destPath = $destDir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save uploaded file.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . trim($subFolder, '/') . '/' . $safeName, 'error' => null];
}
