<?php
/**
 * NexAI Registration Page (Freelancer & Client)
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_role()));
}

$countries = get_country_list();
$pageTitle = 'Create Account';
$activePage = 'register';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-aside">
            <div>
                <span class="hero-eyebrow" style="margin-bottom:1rem;"><?= icon('spark', 14) ?> Join NexAI</span>
                <h2>Build or Hire in the AI Economy</h2>
                <p>Register as an AI Freelancer to showcase your skills and submit proposals, or as a Client Organization to post AI initiatives and hire specialists.</p>
            </div>
            <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:0.55rem; font-size:0.88rem; color:#cbd5e1;">
                <li><?= icon('check', 15) ?> Encrypted password hashing (`password_hash`)</li>
                <li><?= icon('check', 15) ?> Role-isolated dashboards &amp; CSRF protection</li>
                <li><?= icon('check', 15) ?> Instant access to marketplace projects</li>
            </ul>
        </div>

        <div class="auth-form-pane">
            <h1 style="font-size:1.55rem;">Create Your NexAI Account</h1>
            <p class="text-muted text-small mb-2">Already registered? <a href="<?= e(base_url('login.php')) ?>">Sign in here</a></p>

            <form action="<?= e(base_url('actions/auth_action.php')) ?>" method="POST" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="register">

                <div class="role-selector">
                    <div class="role-option">
                        <input type="radio" id="role_freelancer" name="role" value="FREELANCER" checked>
                        <label for="role_freelancer">
                            <strong>AI Freelancer</strong>
                            <span class="text-muted" style="font-size:0.78rem;">Offer skills &amp; bid on projects</span>
                        </label>
                    </div>
                    <div class="role-option">
                        <input type="radio" id="role_client" name="role" value="CLIENT">
                        <label for="role_client">
                            <strong>Client / Org</strong>
                            <span class="text-muted" style="font-size:0.78rem;">Post projects &amp; hire talent</span>
                        </label>
                    </div>
                </div>

                <div class="form-group" id="orgFieldGroup" style="display:none;">
                    <label class="form-label" for="organisation_name">Organisation Name</label>
                    <input type="text" id="organisation_name" name="organisation_name" class="form-control" placeholder="e.g. Aether Health Systems">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" id="primaryNameLabel" for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required placeholder="e.g. Kasun Rajapaksa">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="country">Country</label>
                        <select id="country" name="country" class="form-select" required>
                            <?php foreach ($countries as $country): ?>
                                <option value="<?= e($country) ?>"><?= e($country) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="name@domain.com">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="password">Password (min 8 chars)</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" class="form-control" required minlength="8" placeholder="Create password">
                            <button type="button" class="password-toggle">Show</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm Password</label>
                        <div class="password-field">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" placeholder="Repeat password">
                            <button type="button" class="password-toggle">Show</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-1">Create Account</button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
