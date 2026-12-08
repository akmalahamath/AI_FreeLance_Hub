<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Manage Clients – TalentAI Admin';
$pageHeading    = 'Manage Clients';
$pageSubheading = 'Review, edit, or remove client organization accounts.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$clients = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM Project p WHERE p.client_id = c.client_id) AS project_count
    FROM Client c
    ORDER BY c.client_id DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Registered Client Organizations (<?= count($clients) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter clients...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Organisation &amp; Email</th>
                    <th>Contact Name</th>
                    <th>Country</th>
                    <th>Projects</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $cl): ?>
                    <tr>
                        <td>#<?= (int)$cl['client_id'] ?></td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_update_client">
                                <input type="hidden" name="client_id" value="<?= (int)$cl['client_id'] ?>">
                                <input type="text" name="organisation_name" class="form-control" style="width:185px;padding:6px 8px;font-size:0.84rem;" value="<?= e($cl['organisation_name']) ?>" required>
                                <div class="text-muted" style="font-size:0.8rem;width:100%;"><?= e($cl['email']) ?></div>
                        </td>
                        <td>
                                <input type="text" name="contact_name" class="form-control" style="width:140px;padding:6px 8px;font-size:0.84rem;" value="<?= e($cl['contact_name']) ?>" required>
                        </td>
                        <td>
                                <input type="text" name="country" class="form-control" style="width:125px;padding:6px 8px;font-size:0.84rem;" value="<?= e($cl['country']) ?>" required>
                        </td>
                        <td><?= (int)$cl['project_count'] ?></td>
                        <td>
                            <div class="table-actions">
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                                <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="admin_delete_client">
                                    <input type="hidden" name="client_id" value="<?= (int)$cl['client_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete client <?= e($cl['organisation_name']) ?> and all its projects?">Delete</button>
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
