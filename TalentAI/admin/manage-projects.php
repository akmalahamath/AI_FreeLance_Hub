<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Manage Projects – TalentAI Admin';
$pageHeading    = 'Monitor AI Projects';
$pageSubheading = 'Review all client projects, adjust status if needed, or remove non-compliant listings.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$projects = $pdo->query("SELECT * FROM vw_client_project_summary ORDER BY project_id DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">All Projects (<?= count($projects) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter projects...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project &amp; Client</th>
                    <th>Service</th>
                    <th>Budget</th>
                    <th>Proposals</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $pr): ?>
                    <tr>
                        <td>#<?= (int)$pr['project_id'] ?></td>
                        <td>
                            <strong><?= e($pr['project_title']) ?></strong>
                            <div class="text-muted" style="font-size:0.8rem;"><?= e($pr['organisation_name']) ?> &middot; Due <?= e(format_date($pr['deadline'])) ?></div>
                        </td>
                        <td><?= e($pr['service_name']) ?></td>
                        <td><?= e(format_money($pr['budget'])) ?></td>
                        <td><?= (int)$pr['proposal_count'] ?></td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/project_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_update_status">
                                <input type="hidden" name="project_id" value="<?= (int)$pr['project_id'] ?>">
                                <select name="project_status" class="form-control" style="width:auto;padding:5px 8px;font-size:0.84rem;">
                                    <?php foreach (['Open', 'In Progress', 'Completed', 'Cancelled'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $pr['project_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/project_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_delete_project">
                                <input type="hidden" name="project_id" value="<?= (int)$pr['project_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete project #<?= (int)$pr['project_id'] ?>?">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
