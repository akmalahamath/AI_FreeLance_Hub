

<?php
/**
 * NexAI Client Organisation Profile Page
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

$stmt = $pdo->prepare("SELECT * FROM Client WHERE client_id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

$countries = get_country_list();
$pageTitle = 'Organisation Profile';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Organisation Profile</h1>
                <p>Keep your company details updated so AI specialists understand your domain and goals.</p>
            </div>
        </div>

        <div class="card">
            <form action="<?= e(base_url('actions/client_action.php')) ?>" method="POST" enctype="multipart/form-data" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div style="display:flex; align-items:center; gap:1.25rem; margin-bottom:1.25rem;">
                    <?php if (!empty($client['profile_image'])): ?>
                        <img src="<?= e(base_url($client['profile_image'])) ?>" alt="<?= e($client['organisation_name']) ?>" class="avatar-circle avatar-lg">
                    <?php else: ?>
                        <div class="avatar-circle avatar-lg"><?= e(strtoupper(substr($client['organisation_name'], 0, 1))) ?></div>
                    <?php endif; ?>
                    <div>
                        <label class="form-label" for="profile_image">Organisation Logo (JPG, PNG, WEBP &middot; max 2MB)</label>
                        <input type="file" id="profile_image" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="organisation_name">Organisation Name</label>
                        <input type="text" id="organisation_name" name="organisation_name" class="form-control" required value="<?= e($client['organisation_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="contact_name">Primary Contact Name</label>
                        <input type="text" id="contact_name" name="contact_name" class="form-control" required value="<?= e($client['contact_name']) ?>">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="country">Country</label>
                        <select id="country" name="country" class="form-select" required>
                            <?php foreach ($countries as $c): ?>
                                <option value="<?= e($c) ?>" <?= $client['country'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="client_type">Organisation Type</label>
                        <select id="client_type" name="client_type" class="form-select">
                            <?php foreach (['INDIVIDUAL', 'STARTUP', 'SME', 'ENTERPRISE', 'NON_PROFIT'] as $ct): ?>
                                <option value="<?= e($ct) ?>" <?= $client['client_type'] === $ct ? 'selected' : '' ?>><?= e(ucwords(strtolower(str_replace('_', ' ', $ct)))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="industry">Industry</label>
                        <input type="text" id="industry" name="industry" class="form-control" value="<?= e($client['industry']) ?>" placeholder="e.g. Healthcare AI, FinTech">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" class="form-control" value="<?= e($client['phone']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="website_url">Website URL</label>
                    <input type="url" id="website_url" name="website_url" class="form-control" value="<?= e($client['website_url']) ?>" placeholder="https://company.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Organisation Description</label>
                    <textarea id="description" name="description" class="form-textarea" rows="4"><?= e($client['description']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Organisation Profile</button>
            </form>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
