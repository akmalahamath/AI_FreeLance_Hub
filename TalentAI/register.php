<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

if (is_logged_in()) {
    redirect(role_dashboard_path(current_user_role()));
}

$pageTitle = 'Create Account – TalentAI';
$extraCss  = ['auth.css'];
$selectedRole = $_GET['role'] ?? 'freelancer';
if (!in_array($selectedRole, ['freelancer', 'client'], true)) {
    $selectedRole = 'freelancer';
}

require __DIR__ . '/includes/header.php';
?>

<main class="auth-wrapper">
    <div class="auth-container auth-container-single">
        <div class="auth-main">
            <h1>Create Account</h1>
            <p class="auth-sub">Choose whether you are joining as an AI Freelancer or a Client organization.</p>

            <form method="POST" action="<?= e(url('actions/register_action.php')) ?>" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="role" id="roleInput" value="<?= e($selectedRole) ?>">

                <div class="role-tabs two-cols" role="tablist" aria-label="Registration Role">
                    <button type="button" class="role-tab <?= $selectedRole === 'freelancer' ? 'active' : '' ?>" data-role-tab="freelancer">AI Freelancer</button>
                    <button type="button" class="role-tab <?= $selectedRole === 'client' ? 'active' : '' ?>" data-role-tab="client">Client Organisation</button>
                </div>

                <!-- Freelancer-only fields -->
                <div data-role-fields="freelancer" style="<?= $selectedRole === 'freelancer' ? '' : 'display:none;' ?>">
                    <div class="form-group">
                        <label class="form-label" for="fullName">Full Name <span class="required">*</span></label>
                        <input type="text" id="fullName" name="full_name" class="form-control" data-label="Full Name" data-required-when-visible="1" placeholder="e.g., Dr. Elena Vance" <?= $selectedRole === 'freelancer' ? 'required' : '' ?>>
                        <div class="field-error"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="hourlyRate">Hourly Rate (USD, optional)</label>
                        <input type="number" id="hourlyRate" name="hourly_rate" class="form-control" data-label="Hourly Rate" step="0.01" min="0" placeholder="e.g., 95.00">
                        <div class="field-error"></div>
                    </div>
                </div>

                <!-- Client-only fields -->
                <div data-role-fields="client" style="<?= $selectedRole === 'client' ? '' : 'display:none;' ?>">
                    <div class="form-group">
                        <label class="form-label" for="orgName">Organisation Name <span class="required">*</span></label>
                        <input type="text" id="orgName" name="organisation_name" class="form-control" data-label="Organisation Name" data-required-when-visible="1" placeholder="e.g., NovaMind Labs" <?= $selectedRole === 'client' ? 'required' : '' ?>>
                        <div class="field-error"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="contactName">Contact Person Name <span class="required">*</span></label>
                        <input type="text" id="contactName" name="contact_name" class="form-control" data-label="Contact Name" data-required-when-visible="1" placeholder="e.g., Jordan Blake" <?= $selectedRole === 'client' ? 'required' : '' ?>>
                        <div class="field-error"></div>
                    </div>
                </div>

                <!-- Shared fields -->
                <div class="form-group">
                    <label class="form-label" for="regEmail">Email Address <span class="required">*</span></label>
                    <input type="email" id="regEmail" name="email" class="form-control" data-label="Email Address" placeholder="name@company.com" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="country">Country <span class="required">*</span></label>
                    <input type="text" id="country" name="country" class="form-control" data-label="Country" placeholder="e.g., United Kingdom" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="regPassword">Password <span class="required">*</span></label>
                        <input type="password" id="regPassword" name="password" class="form-control" data-label="Password" minlength="8" placeholder="Min. 8 characters" required>
                        <div class="field-error"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirmPassword">Confirm Password <span class="required">*</span></label>
                        <input type="password" id="confirmPassword" name="confirm_password" class="form-control" data-label="Confirm Password" minlength="8" placeholder="Repeat password" required>
                        <div class="field-error"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
            </form>

            <div class="auth-footer-link">
                Already have an account? <a href="<?= e(url('login.php')) ?>">Sign in here</a>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
