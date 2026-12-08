<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Edit Organisation Profile – TalentAI';
$pageHeading    = 'Edit Organisation Profile';
$pageSubheading = 'Update your organisation name, contact person, country, logo, or password.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("SELECT * FROM Client WHERE client_id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

require __DIR__ . '/../includes/header.php';
?>

<div class="form-card" style="max-width:760px;">
    <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" enctype="multipart/form-data" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_client_profile">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="orgName">Organisation Name <span class="required">*</span></label>
                <input type="text" id="orgName" name="organisation_name" class="form-control" data-label="Organisation Name" value="<?= e($client['organisation_name']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="contactName">Contact Person <span class="required">*</span></label>
                <input type="text" id="contactName" name="contact_name" class="form-control" data-label="Contact Name" value="<?= e($client['contact_name']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Account Email</label>
                <input type="email" id="email" class="form-control" value="<?= e($client['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label class="form-label" for="country">Country <span class="required">*</span></label>
                <input type="text" id="country" name="country" class="form-control" data-label="Country" value="<?= e($client['country']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="profileImage">Organisation Logo (JPG, PNG, WebP &le; 2 MB)</label>
                <input type="file" id="profileImage" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="form-group">
                <label class="form-label" for="newPassword">New Password (optional)</label>
                <input type="password" id="newPassword" name="new_password" class="form-control" data-label="New Password" minlength="8" placeholder="Min. 8 characters">
                <div class="field-error"></div>
            </div>
        </div>

        <div class="table-actions mt-2">
            <button type="submit" class="btn btn-primary">Save Organisation Profile</button>
            <a href="<?= e(url('client/profile.php')) ?>" class="btn btn-outline-dark">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
