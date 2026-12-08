<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Manage Freelancers – TalentAI Admin';
$pageHeading    = 'Manage Freelancers';
$pageSubheading = 'Review, update, or remove freelancer accounts on TalentAI.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$freelancers = $pdo->query("
    SELECT f.*,
           fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
           (SELECT COUNT(*) FROM Proposal pr WHERE pr.freelancer_id = f.freelancer_id) AS proposal_count,
           (SELECT COUNT(*) FROM FreelancerSkill fs WHERE fs.freelancer_id = f.freelancer_id) AS skill_count
    FROM Freelancer f
    ORDER BY f.freelancer_id DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Registered Freelancers (<?= count($freelancers) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter freelancers...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name &amp; Email</th>
                    <th>Country</th>
                    <th>Hourly Rate</th>
                    <th>Metrics</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($freelancers as $fl): ?>
                    <tr>
                        <td>#<?= (int)$fl['freelancer_id'] ?></td>
                        <td>
                            <strong><?= e($fl['full_name']) ?></strong>
                            <div class="text-muted" style="font-size:0.8rem;"><?= e($fl['email']) ?></div>
                        </td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_update_freelancer">
                                <input type="hidden" name="freelancer_id" value="<?= (int)$fl['freelancer_id'] ?>">
                                <input type="hidden" name="full_name" value="<?= e($fl['full_name']) ?>">
                                <input type="text" name="country" class="form-control" style="width:130px;padding:6px 8px;font-size:0.84rem;" value="<?= e($fl['country']) ?>" required>
                        </td>
                        <td>
                                <input type="number" name="hourly_rate" step="0.01" min="0" class="form-control" style="width:100px;padding:6px 8px;font-size:0.84rem;" value="<?= e($fl['hourly_rate'] !== null ? (string)$fl['hourly_rate'] : '') ?>">
                        </td>
                        <td>
                            <?= (int)$fl['skill_count'] ?> skills &middot; <?= (int)$fl['proposal_count'] ?> bids<br>
                            <small class="text-muted">Rating: <?= $fl['avg_rating'] > 0 ? number_format((float)$fl['avg_rating'], 1) : 'New' ?></small>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                                <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="admin_delete_freelancer">
                                    <input type="hidden" name="freelancer_id" value="<?= (int)$fl['freelancer_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete freelancer account <?= e($fl['full_name']) ?>?">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
