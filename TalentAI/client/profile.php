<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Organisation Profile – TalentAI';
$pageHeading    = 'Organisation Profile';
$pageSubheading = 'Review your company details and account summary.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("SELECT * FROM Client WHERE client_id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

$projCount = (int)$pdo->query("SELECT COUNT(*) FROM Project WHERE client_id = " . (int)$clientId)->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel" style="max-width:780px;">
    <div class="panel-header">
        <div class="profile-summary-box">
            <img src="<?= e(get_profile_image_url('client', $clientId)) ?>" alt="Organisation logo" class="profile-avatar-lg">
            <div>
                <h2 class="panel-title" style="font-size:1.35rem;"><?= e($client['organisation_name']) ?></h2>
                <div class="text-muted">Primary Contact: <?= e($client['contact_name']) ?> &middot; <?= e($client['country']) ?></div>
                <div class="mt-1"><strong>Email:</strong> <?= e($client['email']) ?> &nbsp;|&nbsp; <strong>Published Projects:</strong> <?= $projCount ?></div>
            </div>
        </div>
        <a href="<?= e(url('client/edit-profile.php')) ?>" class="btn btn-primary btn-sm">Edit Profile</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
