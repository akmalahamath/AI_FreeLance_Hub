<?php
/**
 * Authentication & Role Authorization Guards
 */

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_role']) && (int)$_SESSION['user_id'] > 0;
}

function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_user_role(): string
{
    return (string)($_SESSION['user_role'] ?? '');
}

function current_user_name(): string
{
    return (string)($_SESSION['user_name'] ?? 'User');
}

function role_dashboard_path(string $role): string
{
    switch ($role) {
        case 'freelancer':
            return 'freelancer/dashboard.php';
        case 'client':
            return 'client/dashboard.php';
        case 'admin':
            return 'admin/dashboard.php';
        default:
            return 'index.php';
    }
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access your workspace.');
        redirect('login.php');
    }
}

function require_role(string $requiredRole): void
{
    require_login();
    if (current_user_role() !== $requiredRole) {
        set_flash('error', 'Access denied. You do not have permission to view that section.');
        redirect(role_dashboard_path(current_user_role()));
    }
}
