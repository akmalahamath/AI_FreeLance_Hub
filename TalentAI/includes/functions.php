<?php
/**
 * Shared Helper Functions
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

function redirect(string $path): void
{
    $target = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0)
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf(string $redirectFallback = 'index.php'): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        set_flash('error', 'Security verification failed. Please refresh and try again.');
        redirect($redirectFallback);
    }
}

function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash_messages']) || !is_array($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function consume_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

function format_money($amount): string
{
    if ($amount === null || $amount === '') {
        return 'Not set';
    }
    return '$' . number_format((float)$amount, 2);
}

function format_date(?string $dateStr, string $format = 'M j, Y'): string
{
    if (empty($dateStr)) {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts ? date($format, $ts) : e($dateStr);
}

function status_badge_class(string $status): string
{
    $map = [
        'Open'        => 'badge-info',
        'In Progress' => 'badge-warning',
        'Completed'   => 'badge-success',
        'Cancelled'   => 'badge-danger',
        'Pending'     => 'badge-warning',
        'Accepted'    => 'badge-success',
        'Rejected'    => 'badge-danger',
        'Withdrawn'   => 'badge-muted',
        'Active'      => 'badge-info',
        'In Review'   => 'badge-purple',
        'Under Review'=> 'badge-warning',
        'Resolved'    => 'badge-success',
        'Dismissed'   => 'badge-muted',
        'Failed'      => 'badge-danger',
        'Refunded'    => 'badge-muted',
        'Beginner'    => 'badge-muted',
        'Intermediate'=> 'badge-info',
        'Advanced'    => 'badge-purple',
        'Expert'      => 'badge-success',
    ];
    return $map[$status] ?? 'badge-muted';
}

function render_stars($rating): string
{
    $val = (int)round((float)$rating);
    $val = max(0, min(5, $val));
    $html = '<span class="star-rating" aria-label="' . $val . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $val ? '<span class="star filled">&#9733;</span>' : '<span class="star">&#9734;</span>';
    }
    $html .= '</span>';
    return $html;
}

function current_script_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (BASE_URL !== '' && strpos($script, BASE_URL) === 0) {
        $script = substr($script, strlen(BASE_URL));
    }
    return ltrim($script, '/');
}

function is_active_page(string $target): string
{
    return current_script_path() === ltrim($target, '/') ? 'active' : '';
}

function get_profile_image_url(string $role, int $userId): string
{
    $roleKey = strtolower($role);
    $exts = ['jpg', 'jpeg', 'png', 'webp'];
    foreach ($exts as $ext) {
        $filename = $roleKey . '_' . $userId . '.' . $ext;
        $fullPath = UPLOAD_PROFILE_DIR . '/' . $filename;
        if (is_file($fullPath)) {
            return url('uploads/profiles/' . $filename . '?v=' . filemtime($fullPath));
        }
    }
    return url('assets/images/placeholders/avatar-default.svg');
}

function save_profile_image(string $role, int $userId, array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Profile image upload failed (error code ' . (int)$file['error'] . ').');
    }
    if ($file['size'] > MAX_PROFILE_IMAGE_BYTES) {
        throw new RuntimeException('Profile image must be 2 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WebP images are allowed for profile photos.');
    }

    if (!is_dir(UPLOAD_PROFILE_DIR)) {
        mkdir(UPLOAD_PROFILE_DIR, 0755, true);
    }

    $roleKey = strtolower($role);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
        $oldFile = UPLOAD_PROFILE_DIR . '/' . $roleKey . '_' . $userId . '.' . $oldExt;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    $dest = UPLOAD_PROFILE_DIR . '/' . $roleKey . '_' . $userId . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Unable to save uploaded profile image.');
    }
    return $dest;
}

function save_project_file(int $projectId, array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Project file upload failed (error code ' . (int)$file['error'] . ').');
    }
    if ($file['size'] > MAX_PROJECT_FILE_BYTES) {
        throw new RuntimeException('Project brief attachment must be 5 MB or smaller.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['pdf', 'txt', 'md', 'png', 'jpg', 'jpeg', 'csv'];
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Allowed project file types: PDF, TXT, MD, CSV, PNG, JPG.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'application/pdf',
        'text/plain',
        'text/markdown',
        'text/csv',
        'application/csv',
        'image/png',
        'image/jpeg',
    ];
    if (!in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException('Invalid file MIME type detected.');
    }

    $dir = UPLOAD_PROJECT_DIR . '/project_' . $projectId;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $base = trim($base, '_') ?: 'attachment';
    $filename = substr($base, 0, 50) . '_' . date('YmdHis') . '.' . $ext;
    $dest = $dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Unable to store uploaded project file.');
    }
    return $filename;
}

function get_project_files(int $projectId): array
{
    $dir = UPLOAD_PROJECT_DIR . '/project_' . $projectId;
    if (!is_dir($dir)) {
        return [];
    }
    $items = [];
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $full = $dir . '/' . $entry;
        if (is_file($full)) {
            $items[] = [
                'name' => $entry,
                'size' => filesize($full),
                'url'  => url('uploads/project_files/project_' . $projectId . '/' . rawurlencode($entry)),
            ];
        }
    }
    return $items;
}

function delete_project_files(int $projectId): void
{
    $dir = UPLOAD_PROJECT_DIR . '/project_' . $projectId;
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) as $entry) {
        if ($entry !== '.' && $entry !== '..') {
            @unlink($dir . '/' . $entry);
        }
    }
    @rmdir($dir);
}
