<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My Freelancer Profile – TalentAI';
$pageHeading    = 'Freelancer Profile';
$pageSubheading = 'Review your specialist credentials, linked skills, and AI service offerings.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("SELECT *, fn_freelancer_avg_rating(freelancer_id) AS avg_rating FROM Freelancer WHERE freelancer_id = ?");
$stmt->execute([$freelancerId]);
$freelancer = $stmt->fetch();

$skillsStmt = $pdo->prepare("
    SELECT s.skill_name, s.skill_category, fs.proficiency_level
    FROM FreelancerSkill fs
    INNER JOIN Skill s ON fs.skill_id = s.skill_id
    WHERE fs.freelancer_id = ?
    ORDER BY s.skill_category, s.skill_name
");
$skillsStmt->execute([$freelancerId]);
$mySkills = $skillsStmt->fetchAll();

$servicesStmt = $pdo->prepare("
    SELECT s.service_name, s.service_category, s.description
    FROM FreelancerService fsv
    INNER JOIN Service s ON fsv.service_id = s.service_id
    WHERE fsv.freelancer_id = ?
    ORDER BY s.service_category, s.service_name
");
$servicesStmt->execute([$freelancerId]);
$myServices = $servicesStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div class="profile-summary-box">
            <img src="<?= e(get_profile_image_url('freelancer', $freelancerId)) ?>" alt="Freelancer avatar" class="profile-avatar-lg">
            <div>
                <h2 class="panel-title" style="font-size:1.35rem;"><?= e($freelancer['full_name']) ?></h2>
                <div class="text-muted"><?= e($freelancer['email']) ?> &middot; <?= e($freelancer['country']) ?></div>
                <div class="mt-1">
                    <strong>Hourly Rate:</strong> <?= e(format_money($freelancer['hourly_rate'])) ?>/hr &nbsp;|&nbsp;
                    <strong>Rating:</strong> <?= render_stars($freelancer['avg_rating']) ?>
                    (<?= $freelancer['avg_rating'] > 0 ? number_format((float)$freelancer['avg_rating'], 1) : 'No reviews yet' ?>)
                </div>
            </div>
        </div>
        <a href="<?= e(url('freelancer/edit-profile.php')) ?>" class="btn btn-primary btn-sm">Edit Profile</a>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">My AI Skills</h2>
            <a href="<?= e(url('freelancer/my-skills.php')) ?>" class="btn btn-outline-dark btn-sm">Manage Skills</a>
        </div>
        <?php if (empty($mySkills)): ?>
            <div class="empty-state">No skills added yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Skill</th><th>Category</th><th>Proficiency</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mySkills as $sk): ?>
                            <tr>
                                <td><strong><?= e($sk['skill_name']) ?></strong></td>
                                <td><?= e($sk['skill_category']) ?></td>
                                <td><span class="badge <?= e(status_badge_class($sk['proficiency_level'])) ?>"><?= e($sk['proficiency_level']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">My AI Services</h2>
            <a href="<?= e(url('freelancer/my-services.php')) ?>" class="btn btn-outline-dark btn-sm">Manage Services</a>
        </div>
        <?php if (empty($myServices)): ?>
            <div class="empty-state">No services selected yet.</div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($myServices as $sv): ?>
                    <div style="padding:12px;border:1px solid var(--slate-200);border-radius:8px;">
                        <div class="flex-between">
                            <strong><?= e($sv['service_name']) ?></strong>
                            <span class="badge badge-purple"><?= e($sv['service_category']) ?></span>
                        </div>
                        <p class="text-muted mt-1" style="font-size:0.86rem;"><?= e($sv['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
