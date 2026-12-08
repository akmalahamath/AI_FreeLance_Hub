<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'Edit Freelancer Profile – TalentAI';
$pageHeading    = 'Edit Profile';
$pageSubheading = 'Update your name, country, hourly rate, avatar, or password.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("SELECT * FROM Freelancer WHERE freelancer_id = ?");
$stmt->execute([$freelancerId]);
$freelancer = $stmt->fetch();

require __DIR__ . '/../includes/header.php';
?>

<div class="form-card" style="max-width:760px;">
    <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" enctype="multipart/form-data" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_freelancer_profile">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="fullName">Full Name <span class="required">*</span></label>
                <input type="text" id="fullName" name="full_name" class="form-control" data-label="Full Name" value="<?= e($freelancer['full_name']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Account Email</label>
                <input type="email" id="email" class="form-control" value="<?= e($freelancer['email']) ?>" disabled>
                <span class="form-hint">Email is your unique account identifier.</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="country">Country <span class="required">*</span></label>
                <input type="text" id="country" name="country" class="form-control" data-label="Country" value="<?= e($freelancer['country']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="hourlyRate">Hourly Rate (USD)</label>
                <input type="number" id="hourlyRate" name="hourly_rate" class="form-control" data-label="Hourly Rate" step="0.01" min="0" value="<?= e($freelancer['hourly_rate'] !== null ? (string)$freelancer['hourly_rate'] : '') ?>">
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="profileImage">Profile Photo (JPG, PNG, WebP &le; 2 MB)</label>
                <input type="file" id="profileImage" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="form-group">
                <label class="form-label" for="newPassword">New Password (leave blank to keep current)</label>
                <input type="password" id="newPassword" name="new_password" class="form-control" data-label="New Password" minlength="8" placeholder="Min. 8 characters">
                <div class="field-error"></div>
            </div>
        </div>

        <div class="table-actions mt-2">
            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            <a href="<?= e(url('freelancer/profile.php')) ?>" class="btn btn-outline-dark">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
