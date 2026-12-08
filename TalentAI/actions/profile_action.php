<?php
/**
 * Profile & Account Action Handler
 * Supports Freelancer self-update, Client self-update, and Admin account management.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(role_dashboard_path(current_user_role()));
}

$role   = current_user_role();
$userId = current_user_id();
$action = trim($_POST['action'] ?? '');

$fallback = role_dashboard_path($role);
require_valid_csrf($fallback);

try {
    if ($action === 'update_freelancer_profile' && $role === 'freelancer') {
        $fullName   = trim($_POST['full_name'] ?? '');
        $country    = trim($_POST['country'] ?? '');
        $hourlyRaw  = trim($_POST['hourly_rate'] ?? '');
        $newPass    = $_POST['new_password'] ?? '';

        if ($fullName === '' || $country === '') {
            set_flash('error', 'Full name and country are required.');
            redirect('freelancer/edit-profile.php');
        }

        $hourlyRate = null;
        if ($hourlyRaw !== '') {
            if (!is_numeric($hourlyRaw) || (float)$hourlyRaw < 0) {
                set_flash('error', 'Hourly rate must be a non-negative number.');
                redirect('freelancer/edit-profile.php');
            }
            $hourlyRate = round((float)$hourlyRaw, 2);
        }

        if ($newPass !== '' && strlen($newPass) < 8) {
            set_flash('error', 'New password must be at least 8 characters.');
            redirect('freelancer/edit-profile.php');
        }

        if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            save_profile_image('freelancer', $userId, $_FILES['profile_image']);
        }

        if ($newPass !== '') {
            $stmt = $pdo->prepare("UPDATE Freelancer SET full_name = ?, country = ?, hourly_rate = ?, password_hash = ? WHERE freelancer_id = ?");
            $stmt->execute([$fullName, $country, $hourlyRate, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE Freelancer SET full_name = ?, country = ?, hourly_rate = ? WHERE freelancer_id = ?");
            $stmt->execute([$fullName, $country, $hourlyRate, $userId]);
        }

        $_SESSION['user_name'] = $fullName;
        set_flash('success', 'Freelancer profile updated successfully.');
        redirect('freelancer/profile.php');
    }

    if ($action === 'update_client_profile' && $role === 'client') {
        $orgName     = trim($_POST['organisation_name'] ?? '');
        $contactName = trim($_POST['contact_name'] ?? '');
        $country     = trim($_POST['country'] ?? '');
        $newPass     = $_POST['new_password'] ?? '';

        if ($orgName === '' || $contactName === '' || $country === '') {
            set_flash('error', 'Organisation name, contact name, and country are required.');
            redirect('client/edit-profile.php');
        }

        if ($newPass !== '' && strlen($newPass) < 8) {
            set_flash('error', 'New password must be at least 8 characters.');
            redirect('client/edit-profile.php');
        }

        if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            save_profile_image('client', $userId, $_FILES['profile_image']);
        }

        if ($newPass !== '') {
            $stmt = $pdo->prepare("UPDATE Client SET organisation_name = ?, contact_name = ?, country = ?, password_hash = ? WHERE client_id = ?");
            $stmt->execute([$orgName, $contactName, $country, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE Client SET organisation_name = ?, contact_name = ?, country = ? WHERE client_id = ?");
            $stmt->execute([$orgName, $contactName, $country, $userId]);
        }

        $_SESSION['user_name'] = $orgName;
        set_flash('success', 'Organisation profile updated successfully.');
        redirect('client/profile.php');
    }

    if ($action === 'admin_update_freelancer' && $role === 'admin') {
        $targetId  = (int)($_POST['freelancer_id'] ?? 0);
        $fullName  = trim($_POST['full_name'] ?? '');
        $country   = trim($_POST['country'] ?? '');
        $hourlyRaw = trim($_POST['hourly_rate'] ?? '');
        $rate      = ($hourlyRaw !== '' && is_numeric($hourlyRaw) && (float)$hourlyRaw >= 0) ? round((float)$hourlyRaw, 2) : null;

        if ($targetId <= 0 || $fullName === '' || $country === '') {
            set_flash('error', 'Invalid freelancer details provided.');
            redirect('admin/manage-freelancers.php');
        }
        $stmt = $pdo->prepare("UPDATE Freelancer SET full_name = ?, country = ?, hourly_rate = ? WHERE freelancer_id = ?");
        $stmt->execute([$fullName, $country, $rate, $targetId]);
        set_flash('success', 'Freelancer account updated.');
        redirect('admin/manage-freelancers.php');
    }

    if ($action === 'admin_delete_freelancer' && $role === 'admin') {
        $targetId = (int)($_POST['freelancer_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Freelancer WHERE freelancer_id = ?");
        $stmt->execute([$targetId]);
        set_flash('success', 'Freelancer account removed.');
        redirect('admin/manage-freelancers.php');
    }

    if ($action === 'admin_update_client' && $role === 'admin') {
        $targetId    = (int)($_POST['client_id'] ?? 0);
        $orgName     = trim($_POST['organisation_name'] ?? '');
        $contactName = trim($_POST['contact_name'] ?? '');
        $country     = trim($_POST['country'] ?? '');

        if ($targetId <= 0 || $orgName === '' || $contactName === '' || $country === '') {
            set_flash('error', 'Invalid client details provided.');
            redirect('admin/manage-clients.php');
        }
        $stmt = $pdo->prepare("UPDATE Client SET organisation_name = ?, contact_name = ?, country = ? WHERE client_id = ?");
        $stmt->execute([$orgName, $contactName, $country, $targetId]);
        set_flash('success', 'Client account updated.');
        redirect('admin/manage-clients.php');
    }

    if ($action === 'admin_delete_client' && $role === 'admin') {
        $targetId = (int)($_POST['client_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Client WHERE client_id = ?");
        $stmt->execute([$targetId]);
        set_flash('success', 'Client account removed.');
        redirect('admin/manage-clients.php');
    }

    set_flash('error', 'Unsupported profile action.');
    redirect($fallback);
} catch (PDOException $e) {
    error_log('Profile action error: ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        set_flash('error', 'Cannot remove this account because it is linked to existing assignments, payments, reviews, or disputes.');
    } else {
        set_flash('error', $e->errorInfo[2] ?? $e->getMessage());
    }
    redirect($fallback);
} catch (Throwable $e) {
    error_log('Profile action error: ' . $e->getMessage());
    set_flash('error', $e->getMessage());
    redirect($fallback);
}
