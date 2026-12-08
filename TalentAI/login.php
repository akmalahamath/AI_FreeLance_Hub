<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

if (is_logged_in()) {
    redirect(role_dashboard_path(current_user_role()));
}

$pageTitle = 'Sign In – TalentAI';
$extraCss  = ['auth.css'];
$selectedRole = $_GET['role'] ?? 'freelancer';
if (!in_array($selectedRole, ['freelancer', 'client', 'admin'], true)) {
    $selectedRole = 'freelancer';
}

require __DIR__ . '/includes/header.php';
?>

<main class="auth-wrapper">
    <div class="auth-container auth-container-single">
        <div class="auth-main">
            <h1>Sign In</h1>
            <p class="auth-sub">Select your account role and enter your credentials.</p>

            <form method="POST" action="<?= e(url('actions/login_action.php')) ?>" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="role" id="roleInput" value="<?= e($selectedRole) ?>">

                <div class="role-tabs" role="tablist" aria-label="Account Role">
                    <button type="button" class="role-tab <?= $selectedRole === 'freelancer' ? 'active' : '' ?>" data-role-tab="freelancer">Freelancer</button>
                    <button type="button" class="role-tab <?= $selectedRole === 'client' ? 'active' : '' ?>" data-role-tab="client">Client</button>
                    <button type="button" class="role-tab <?= $selectedRole === 'admin' ? 'active' : '' ?>" data-role-tab="admin">Admin</button>
                </div>

                <div class="form-group">
                    <label class="form-label" for="loginEmail">Email Address <span class="required">*</span></label>
                    <input type="email" id="loginEmail" name="email" class="form-control" data-label="Email Address" placeholder="you@domain.com" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="loginPassword">Password <span class="required">*</span></label>
                    <input type="password" id="loginPassword" name="password" class="form-control" data-label="Password" placeholder="Enter your password" required>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Sign In to Workspace</button>
            </form>

            <div class="auth-footer-link">
                Don't have an account yet? <a href="<?= e(url('register.php')) ?>">Create a Freelancer or Client account</a>
            </div>

            <div class="sample-login-inline">
                <span class="sample-login-label">Sample Login</span>
                <div class="demo-quick-btns">
                    <button type="button" class="demo-fill-btn" data-demo-role="freelancer" data-demo-email="aarav.mehta@freelance.ai" data-demo-pass="Password123!">Freelancer</button>
                    <button type="button" class="demo-fill-btn" data-demo-role="client" data-demo-email="rachel@aetherhealth.com" data-demo-pass="Password123!">Client</button>
                    <button type="button" class="demo-fill-btn" data-demo-role="admin" data-demo-email="admin@talentai.io" data-demo-pass="Password123!">Admin</button>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
