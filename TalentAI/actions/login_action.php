<?php
/**
 * Login Action Handler
 * Validates credentials against the role-specific entity table (Freelancer, Client, or Admin).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

require_valid_csrf('login.php');

$role     = trim($_POST['role'] ?? '');
$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!in_array($role, ['freelancer', 'client', 'admin'], true)) {
    set_flash('error', 'Please select a valid account role.');
    redirect('login.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    set_flash('error', 'Please enter a valid email address and password.');
    redirect('login.php?role=' . urlencode($role));
}

$tableMap = [
    'freelancer' => ['table' => 'Freelancer', 'id_col' => 'freelancer_id', 'name_col' => 'full_name'],
    'client'     => ['table' => 'Client',     'id_col' => 'client_id',     'name_col' => 'organisation_name'],
    'admin'      => ['table' => 'Admin',      'id_col' => 'admin_id',      'name_col' => 'full_name'],
];

$meta = $tableMap[$role];
$sql  = sprintf(
    'SELECT %s AS user_id, %s AS display_name, email, password_hash FROM %s WHERE email = ? LIMIT 1',
    $meta['id_col'],
    $meta['name_col'],
    $meta['table']
);

$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);
$account = $stmt->fetch();

if (!$account || !password_verify($password, $account['password_hash'])) {
    set_flash('error', 'Invalid email or password for the selected ' . ucfirst($role) . ' role.');
    redirect('login.php?role=' . urlencode($role));
}

session_regenerate_id(true);
$_SESSION['user_id']    = (int)$account['user_id'];
$_SESSION['user_role']  = $role;
$_SESSION['user_name']  = $account['display_name'];
$_SESSION['user_email'] = $account['email'];

set_flash('success', 'Welcome back, ' . $account['display_name'] . '!');
redirect(role_dashboard_path($role));
