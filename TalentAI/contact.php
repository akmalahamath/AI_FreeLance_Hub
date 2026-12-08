<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Contact Support – TalentAI';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('contact.php');
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $topic   = trim($_POST['topic'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($message) < 10) {
        set_flash('error', 'Please provide your name, a valid email, and a message of at least 10 characters.');
    } else {
        set_flash('success', 'Thank you, ' . $name . '. Your inquiry regarding "' . ($topic ?: 'General Support') . '" has been received by the TalentAI support team.');
        redirect('contact.php');
    }
}

$admins = $pdo->query("SELECT full_name, email, admin_role FROM Admin ORDER BY admin_id ASC LIMIT 4")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Contact TalentAI</h1>
        <p>Questions about enterprise AI scoping, specialist onboarding, or milestone records? Reach our platform operations team.</p>
    </div>
</section>

<section class="section">
    <div class="container grid-2">
        <div class="form-card">
            <h2 class="card-title mb-2">Send a Message</h2>
            <form method="POST" action="<?= e(url('contact.php')) ?>" data-validate="true">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="name">Full Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" data-label="Full Name" required>
                    <div class="field-error"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Work Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" data-label="Email" required>
                    <div class="field-error"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="topic">Topic</label>
                    <select id="topic" name="topic" class="form-control">
                        <option value="Client Project Scoping">Client Project Scoping</option>
                        <option value="Freelancer Verification">Freelancer Verification</option>
                        <option value="Payments & Assignments">Payments &amp; Assignments</option>
                        <option value="Technical Support">Technical Support</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="message">Message <span class="required">*</span></label>
                    <textarea id="message" name="message" class="form-control" data-label="Message" minlength="10" required></textarea>
                    <div class="field-error"></div>
                </div>
                <button type="submit" class="btn btn-primary">Submit Inquiry</button>
            </form>
        </div>

        <div class="card">
            <h2 class="card-title mb-2">Platform Operations Directory</h2>
            <p class="card-text mb-3" style="flex:0;">
                TalentAI is administered by specialized operations leads who curate the AI Skill and Service catalogs and oversee marketplace integrity.
            </p>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php foreach ($admins as $adm): ?>
                    <div style="padding:12px 14px;border:1px solid var(--slate-200);border-radius:8px;background:var(--slate-50);">
                        <div style="font-weight:700;color:var(--navy-900);"><?= e($adm['full_name']) ?></div>
                        <div class="text-muted" style="font-size:0.86rem;"><?= e($adm['admin_role']) ?> &middot; <?= e($adm['email']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
