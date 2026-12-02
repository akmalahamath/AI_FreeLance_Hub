<?php
/**
 * NexAI Authentication, Session Security, CSRF & Role-Based Access Control
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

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

function verify_csrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        set_flash('danger', 'Security validation failed (invalid CSRF token). Please submit the form again.');
        return false;
    }
    return true;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

function current_role(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['user_id'],
        'role'     => $_SESSION['user_role'],
        'name'     => $_SESSION['user_name'] ?? 'User',
        'email'    => $_SESSION['user_email'] ?? '',
        'sub_role' => $_SESSION['admin_role'] ?? null,
    ];
}

function dashboard_path_for_role(?string $role): string
{
    return match (strtoupper((string) $role)) {
        'FREELANCER' => 'freelancer/dashboard.php',
        'CLIENT'     => 'client/dashboard.php',
        'ADMIN'      => 'admin/dashboard.php',
        default      => 'index.php',
    };
}

function login_user(int $id, string $role, string $name, string $email, ?string $subRole = null): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = $id;
    $_SESSION['user_role']  = strtoupper($role);
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;
    if ($subRole !== null) {
        $_SESSION['admin_role'] = $subRole;
    } else {
        unset($_SESSION['admin_role']);
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
}

function require_role(string|array $allowedRoles): void
{
    require_login();
    $allowed = array_map('strtoupper', (array) $allowedRoles);
    $role    = strtoupper((string) current_role());

    if (!in_array($role, $allowed, true)) {
        set_flash('danger', 'Unauthorized access: you do not have permission to view that workspace.');
        redirect(dashboard_path_for_role($role));
    }
}

/**
 * List of countries shared across registration & profile forms.
 */
function get_country_list(): array
{
    return [
        'Sri Lanka', 'United Kingdom', 'United States', 'Canada', 'Australia',
        'India', 'Singapore', 'Germany', 'France', 'Japan', 'Sweden',
        'United Arab Emirates', 'Netherlands', 'Ireland', 'Malaysia', 'Other',
    ];
}
