<?php
/**
 * NexAI Client Organisation Profile Form Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('client/profile.php');
}

$pdo      = get_db_connection();
$clientId = current_user()['id'];
$action   = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    $orgName     = trim($_POST['organisation_name'] ?? '');
    $contactName = trim($_POST['contact_name'] ?? '');
    $country     = trim($_POST['country'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $clientType  = strtoupper(trim($_POST['client_type'] ?? 'STARTUP'));
    $industry    = trim($_POST['industry'] ?? '');
    $website     = trim($_POST['website_url'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($orgName === '' || $contactName === '' || $country === '') {
        set_flash('danger', 'Organisation name, contact name, and country are required.');
        redirect('client/profile.php');
    }
    if (!in_array($clientType, ['INDIVIDUAL', 'STARTUP', 'SME', 'ENTERPRISE', 'NON_PROFIT'], true)) {
        $clientType = 'STARTUP';
    }

    $upload = handle_file_upload(
        $_FILES['profile_image'] ?? [],
        'profiles',
        ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
        2097152
    );
    if (!$upload['ok']) {
        set_flash('danger', $upload['error']);
        redirect('client/profile.php');
    }

    if ($upload['path'] !== null) {
        $stmt = $pdo->prepare("
            UPDATE Client
               SET organisation_name = ?, contact_name = ?, country = ?, phone = ?,
                   client_type = ?, industry = ?, website_url = ?, description = ?, profile_image = ?
             WHERE client_id = ?
        ");
        $stmt->execute([$orgName, $contactName, $country, $phone, $clientType, $industry, $website, $description, $upload['path'], $clientId]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE Client
               SET organisation_name = ?, contact_name = ?, country = ?, phone = ?,
                   client_type = ?, industry = ?, website_url = ?, description = ?
             WHERE client_id = ?
        ");
        $stmt->execute([$orgName, $contactName, $country, $phone, $clientType, $industry, $website, $description, $clientId]);
    }

    $_SESSION['user_name'] = $orgName;
    set_flash('success', 'Organisation profile updated successfully.');
    redirect('client/profile.php');
}

set_flash('danger', 'Unknown client profile action.');
redirect('client/profile.php');
