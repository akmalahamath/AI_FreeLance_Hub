<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Monitor Reviews – TalentAI Admin';
$pageHeading    = 'Monitor Project Reviews';
$pageSubheading = 'Inspect client and freelancer reviews and remove policy violations if necessary.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$reviews = $pdo->query("
    SELECT *
    FROM vw_review_details
    ORDER BY review_id DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">All Reviews (<?= count($reviews) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter reviews...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Participants</th>
                    <th>Reviewer</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $rev): ?>
                    <tr>
                        <td>#<?= (int)$rev['review_id'] ?></td>
                        <td><strong><?= e($rev['project_title']) ?></strong></td>
                        <td><?= e($rev['organisation_name']) ?> / <?= e($rev['freelancer_name']) ?></td>
                        <td><span class="badge badge-info"><?= e($rev['reviewer_type']) ?></span></td>
                        <td><?= render_stars($rev['rating']) ?></td>
                        <td style="max-width:280px;"><?= e($rev['comment']) ?></td>
                        <td><?= e(format_date($rev['review_date'] ?? null)) ?></td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/review_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_delete_review">
                                <input type="hidden" name="review_id" value="<?= (int)$rev['review_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete review #<?= (int)$rev['review_id'] ?>?">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
