<?php
/**
 * NexAI Authentication Action Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!verify_csrf()) {
    $action = $_POST['action'] ?? 'login';
    redirect($action === 'register' ? 'register.php' : 'login.php');
}

$pdo    = get_db_connection();
$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $loginRole = strtoupper(trim($_POST['login_role'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        set_flash('danger', 'Please provide a valid email address and password.');
        redirect('login.php');
    }

    $candidates = [];
    if ($loginRole === '' || $loginRole === 'ADMIN') {
        $stmt = $pdo->prepare("SELECT admin_id AS id, full_name AS name, email, password_hash, admin_role, account_status FROM Admin WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($row = $stmt->fetch()) {
            $row['role'] = 'ADMIN';
            $candidates[] = $row;
        }
    }
    if ($loginRole === '' || $loginRole === 'CLIENT') {
        $stmt = $pdo->prepare("SELECT client_id AS id, organisation_name AS name, email, password_hash, account_status FROM Client WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($row = $stmt->fetch()) {
            $row['role'] = 'CLIENT';
            $candidates[] = $row;
        }
    }
    if ($loginRole === '' || $loginRole === 'FREELANCER') {
        $stmt = $pdo->prepare("SELECT freelancer_id AS id, full_name AS name, email, password_hash, account_status FROM Freelancer WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($row = $stmt->fetch()) {
            $row['role'] = 'FREELANCER';
            $candidates[] = $row;
        }
    }

    foreach ($candidates as $user) {
        if (password_verify($password, $user['password_hash'])) {
            if (in_array(strtoupper($user['account_status']), ['SUSPENDED', 'DISABLED'], true)) {
                set_flash('danger', 'Your account is currently suspended. Please contact platform support.');
                redirect('login.php');
            }
            login_user(
                (int) $user['id'],
                $user['role'],
                $user['name'],
                $user['email'],
                $user['admin_role'] ?? null
            );
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect(dashboard_path_for_role($user['role']));
        }
    }

    set_flash('danger', 'Invalid email address or password.');
    redirect('login.php');
}

if ($action === 'register') {
    $role     = strtoupper(trim($_POST['role'] ?? ''));
    $fullName = trim($_POST['full_name'] ?? '');
    $orgName  = trim($_POST['organisation_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $country  = trim($_POST['country'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!in_array($role, ['FREELANCER', 'CLIENT'], true)) {
        set_flash('danger', 'Please select a valid role (Freelancer or Client).');
        redirect('register.php');
    }
    if ($fullName === '' || $country === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Please fill in all required registration fields with a valid email.');
        redirect('register.php');
    }
    if ($role === 'CLIENT' && $orgName === '') {
        set_flash('danger', 'Organisation name is required for Client accounts.');
        redirect('register.php');
    }
    if (strlen($password) < 8) {
        set_flash('danger', 'Password must be at least 8 characters long.');
        redirect('register.php');
    }
    if ($password !== $confirm) {
        set_flash('danger', 'Password and confirmation password do not match.');
        redirect('register.php');
    }

    // Ensure email is globally unique across Freelancer, Client, and Admin
    foreach (['Freelancer', 'Client', 'Admin'] as $table) {
        $chk = $pdo->prepare("SELECT 1 FROM {$table} WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            set_flash('danger', 'An account with that email address already exists.');
            redirect('register.php');
        }
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($role === 'FREELANCER') {
        $ins = $pdo->prepare("
            INSERT INTO Freelancer (full_name, email, password_hash, country, hourly_rate, account_status)
            VALUES (?, ?, ?, ?, 0.00, 'ACTIVE')
        ");
        $ins->execute([$fullName, $email, $hash, $country]);
        $newId = (int) $pdo->lastInsertId();
        login_user($newId, 'FREELANCER', $fullName, $email);
        set_flash('success', 'Freelancer account created! Complete your profile, AI skills, and services below.');
        redirect('freelancer/profile.php');
    } else {
        $ins = $pdo->prepare("
            INSERT INTO Client (organisation_name, contact_name, email, password_hash, country, account_status)
            VALUES (?, ?, ?, ?, ?, 'ACTIVE')
        ");
        $ins->execute([$orgName, $fullName, $email, $hash, $country]);
        $newId = (int) $pdo->lastInsertId();
        login_user($newId, 'CLIENT', $orgName, $email);
        set_flash('success', 'Client account created! You can now post your first AI project.');
        redirect('client/dashboard.php');
    }
}

set_flash('danger', 'Unsupported authentication action.');
redirect('login.php');
