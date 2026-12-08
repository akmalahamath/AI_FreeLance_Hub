<?php
/**
 * Registration Action Handler
 * Public registration is strictly restricted to Freelancer and Client roles.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

require_valid_csrf('register.php');

$role            = trim($_POST['role'] ?? '');
$email           = strtolower(trim($_POST['email'] ?? ''));
$country         = trim($_POST['country'] ?? '');
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (!in_array($role, ['freelancer', 'client'], true)) {
    set_flash('error', 'Public registration is available for Freelancer and Client accounts only.');
    redirect('register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Please enter a valid email address.');
    redirect('register.php?role=' . urlencode($role));
}

if ($country === '') {
    set_flash('error', 'Country is required.');
    redirect('register.php?role=' . urlencode($role));
}

if (strlen($password) < 8) {
    set_flash('error', 'Password must be at least 8 characters long.');
    redirect('register.php?role=' . urlencode($role));
}

if ($password !== $confirmPassword) {
    set_flash('error', 'Password and confirmation do not match.');
    redirect('register.php?role=' . urlencode($role));
}

// Prevent duplicate emails across all three account tables
$dupCheck = $pdo->prepare("
    SELECT email FROM Freelancer WHERE email = ?
    UNION ALL
    SELECT email FROM Client WHERE email = ?
    UNION ALL
    SELECT email FROM Admin WHERE email = ?
    LIMIT 1
");
$dupCheck->execute([$email, $email, $email]);
if ($dupCheck->fetch()) {
    set_flash('error', 'An account with this email address already exists.');
    redirect('register.php?role=' . urlencode($role));
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    if ($role === 'freelancer') {
        $fullName   = trim($_POST['full_name'] ?? '');
        $hourlyRaw  = trim($_POST['hourly_rate'] ?? '');
        $hourlyRate = null;

        if ($fullName === '') {
            set_flash('error', 'Full name is required for freelancer registration.');
            redirect('register.php?role=freelancer');
        }
        if ($hourlyRaw !== '') {
            if (!is_numeric($hourlyRaw) || (float)$hourlyRaw < 0) {
                set_flash('error', 'Hourly rate must be a non-negative number.');
                redirect('register.php?role=freelancer');
            }
            $hourlyRate = round((float)$hourlyRaw, 2);
        }

        $stmt = $pdo->prepare("
            INSERT INTO Freelancer (full_name, email, password_hash, country, hourly_rate)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$fullName, $email, $hash, $country, $hourlyRate]);
    } else {
        $orgName     = trim($_POST['organisation_name'] ?? '');
        $contactName = trim($_POST['contact_name'] ?? '');

        if ($orgName === '' || $contactName === '') {
            set_flash('error', 'Organisation name and contact name are required for client registration.');
            redirect('register.php?role=client');
        }

        $stmt = $pdo->prepare("
            INSERT INTO Client (organisation_name, contact_name, email, password_hash, country)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orgName, $contactName, $email, $hash, $country]);
    }

    set_flash('success', 'Your ' . ucfirst($role) . ' account has been created! Please sign in.');
    redirect('login.php?role=' . urlencode($role));
} catch (PDOException $e) {
    error_log('Registration failed: ' . $e->getMessage());
    set_flash('error', 'Unable to complete registration. Please check your details and try again.');
    redirect('register.php?role=' . urlencode($role));
}
