<?php
/**
 * NexAI Login Page
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_role()));
}

$pageTitle = 'Sign In';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-aside">
            <div>
                <span class="hero-eyebrow" style="margin-bottom:1rem;"><?= icon('shield', 14) ?> Secure Portal Access</span>
                <h2>Welcome back to NexAI</h2>
                <p>Sign in with your Freelancer, Client, or Administrator credentials to manage AI projects, proposals, assignments, and payments.</p>
            </div>
            <div style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.14); border-radius:12px; padding:1rem; font-size:0.84rem;">
                <strong style="display:block; margin-bottom:0.4rem; color:#e2e8f0;">Sample Accounts (Local Testing)</strong>
                <div style="color:#cbd5e1;">Freelancer: <code>elena.vance@nexai.dev</code> / <code>NexAI@2026</code></div>
                <div style="color:#cbd5e1;">Client: <code>priya@aetherhealth.io</code> / <code>NexAI@2026</code></div>
                <div style="color:#cbd5e1;">Admin: <code>admin@nexai.io</code> / <code>Admin@2026</code></div>
            </div>
        </div>

        <div class="auth-form-pane">
            <h1 style="font-size:1.55rem;">Sign In to Your Workspace</h1>
            <p class="text-muted text-small mb-3">New to NexAI? <a href="<?= e(base_url('register.php')) ?>">Create an account</a></p>

            <form action="<?= e(base_url('actions/auth_action.php')) ?>" method="POST" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="you@company.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password">
                        <button type="button" class="password-toggle">Show</button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_role">Account Role (Optional)</label>
                    <select id="login_role" name="login_role" class="form-select">
                        <option value="">Auto-detect by Email</option>
                        <option value="FREELANCER">Freelancer</option>
                        <option value="CLIENT">Client / Organization</option>
                        <option value="ADMIN">Administrator</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-2">Sign In</button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
