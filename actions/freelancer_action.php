<?php
/**
 * NexAI Freelancer Profile, Skills & Services Form Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('freelancer/profile.php');
}

$pdo          = get_db_connection();
$freelancerId = current_user()['id'];
$action       = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    $fullName   = trim($_POST['full_name'] ?? '');
    $country    = trim($_POST['country'] ?? '');
    $hourlyRate = $_POST['hourly_rate'] ?? '0';
    $title      = trim($_POST['professional_title'] ?? '');
    $bio        = trim($_POST['bio'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $portfolio  = trim($_POST['portfolio_url'] ?? '');
    $avail      = strtoupper(trim($_POST['availability_status'] ?? 'AVAILABLE'));

    if ($fullName === '' || $country === '' || !is_numeric($hourlyRate) || (float) $hourlyRate < 0) {
        set_flash('danger', 'Please enter a valid full name, country, and non-negative hourly rate.');
        redirect('freelancer/profile.php');
    }
    if (!in_array($avail, ['AVAILABLE', 'BUSY', 'UNAVAILABLE'], true)) {
        $avail = 'AVAILABLE';
    }

    $upload = handle_file_upload(
        $_FILES['profile_image'] ?? [],
        'profiles',
        ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
        2097152
    );
    if (!$upload['ok']) {
        set_flash('danger', $upload['error']);
        redirect('freelancer/profile.php');
    }

    if ($upload['path'] !== null) {
        $stmt = $pdo->prepare("
            UPDATE Freelancer
               SET full_name = ?, country = ?, hourly_rate = ?, professional_title = ?,
                   bio = ?, phone = ?, portfolio_url = ?, availability_status = ?, profile_image = ?
             WHERE freelancer_id = ?
        ");
        $stmt->execute([$fullName, $country, (float) $hourlyRate, $title, $bio, $phone, $portfolio, $avail, $upload['path'], $freelancerId]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE Freelancer
               SET full_name = ?, country = ?, hourly_rate = ?, professional_title = ?,
                   bio = ?, phone = ?, portfolio_url = ?, availability_status = ?
             WHERE freelancer_id = ?
        ");
        $stmt->execute([$fullName, $country, (float) $hourlyRate, $title, $bio, $phone, $portfolio, $avail, $freelancerId]);
    }

    $_SESSION['user_name'] = $fullName;
    set_flash('success', 'Freelancer profile updated successfully.');
    redirect('freelancer/profile.php');
}

if ($action === 'add_skill') {
    $skillId     = (int) ($_POST['skill_id'] ?? 0);
    $proficiency = trim($_POST['proficiency_level'] ?? 'Intermediate');
    $years       = $_POST['years_experience'] ?? '1.0';

    if ($skillId <= 0 || !in_array($proficiency, ['Beginner', 'Intermediate', 'Advanced', 'Expert'], true) || !is_numeric($years) || (float) $years < 0) {
        set_flash('danger', 'Please select a valid skill, proficiency level, and years of experience.');
        redirect('freelancer/profile.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO FreelancerSkill (freelancer_id, skill_id, proficiency_level, years_experience)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            proficiency_level = VALUES(proficiency_level),
            years_experience  = VALUES(years_experience)
    ");
    $stmt->execute([$freelancerId, $skillId, $proficiency, (float) $years]);
    set_flash('success', 'AI skill saved to your profile.');
    redirect('freelancer/profile.php');
}

if ($action === 'remove_skill') {
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM FreelancerSkill WHERE freelancer_id = ? AND skill_id = ?");
    $stmt->execute([$freelancerId, $skillId]);
    set_flash('info', 'Skill removed from your profile.');
    redirect('freelancer/profile.php');
}

if ($action === 'add_service') {
    $serviceId    = (int) ($_POST['service_id'] ?? 0);
    $customRate   = $_POST['custom_rate'] ?? '0';
    $deliveryDays = (int) ($_POST['delivery_days'] ?? 14);
    $tagline      = trim($_POST['service_tagline'] ?? '');

    if ($serviceId <= 0 || !is_numeric($customRate) || (float) $customRate < 0 || $deliveryDays < 1) {
        set_flash('danger', 'Please provide a valid service, rate, and delivery timeframe.');
        redirect('freelancer/profile.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO FreelancerService (freelancer_id, service_id, custom_rate, delivery_days, service_tagline)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            custom_rate     = VALUES(custom_rate),
            delivery_days   = VALUES(delivery_days),
            service_tagline = VALUES(service_tagline)
    ");
    $stmt->execute([$freelancerId, $serviceId, (float) $customRate, $deliveryDays, $tagline]);
    set_flash('success', 'AI service package saved.');
    redirect('freelancer/profile.php');
}

if ($action === 'remove_service') {
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM FreelancerService WHERE freelancer_id = ? AND service_id = ?");
    $stmt->execute([$freelancerId, $serviceId]);
    set_flash('info', 'Service package removed.');
    redirect('freelancer/profile.php');
}

set_flash('danger', 'Unknown freelancer action.');
redirect('freelancer/profile.php');
