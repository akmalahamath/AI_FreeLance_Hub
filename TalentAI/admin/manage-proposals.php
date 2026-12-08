<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Monitor Proposals – TalentAI Admin';
$pageHeading    = 'Monitor Proposals';
$pageSubheading = 'Inspect all freelancer proposals submitted across platform projects.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$proposals = $pdo->query("SELECT * FROM vw_freelancer_proposal_summary ORDER BY proposal_id DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">All Proposals (<?= count($proposals) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter proposals...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Freelancer</th>
                    <th>Client</th>
                    <th>Bid</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($proposals as $pr): ?>
                    <tr>
                        <td>#<?= (int)$pr['proposal_id'] ?></td>
                        <td><strong><?= e($pr['project_title']) ?></strong></td>
                        <td><?= e($pr['freelancer_name']) ?></td>
                        <td><?= e($pr['organisation_name']) ?></td>
                        <td><?= e(format_money($pr['proposed_amount'])) ?></td>
                        <td><span class="badge <?= e(status_badge_class($pr['proposal_status'])) ?>"><?= e($pr['proposal_status']) ?></span></td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/proposal_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_delete_proposal">
                                <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove proposal #<?= (int)$pr['proposal_id'] ?>?">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
