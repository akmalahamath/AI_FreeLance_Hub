<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'My Projects – TalentAI';
$pageHeading    = 'My Published Projects';
$pageSubheading = 'Create, inspect, edit, or delete your organization\'s AI projects.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("
    SELECT * FROM vw_client_project_summary
    WHERE client_id = ?
    ORDER BY project_id DESC
");
$stmt->execute([$clientId]);
$projects = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Projects (<?= count($projects) ?>)</h2>
        <a href="<?= e(url('client/post-project.php')) ?>" class="btn btn-primary btn-sm">+ Post AI Project</a>
    </div>

    <?php if (empty($projects)): ?>
        <div class="empty-state">You haven't posted any projects yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title &amp; Service</th>
                        <th>Budget</th>
                        <th>Deadline</th>
                        <th>Proposals</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $proj): ?>
                        <tr>
                            <td>#<?= (int)$proj['project_id'] ?></td>
                            <td>
                                <strong><?= e($proj['project_title']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;"><?= e($proj['service_name']) ?></div>
                            </td>
                            <td><?= e(format_money($proj['budget'])) ?></td>
                            <td><?= e(format_date($proj['deadline'])) ?></td>
                            <td><?= (int)$proj['proposal_count'] ?></td>
                            <td><span class="badge <?= e(status_badge_class($proj['project_status'])) ?>"><?= e($proj['project_status']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(url('client/project-details.php?id=' . (int)$proj['project_id'])) ?>" class="btn btn-primary btn-sm">Manage</a>
                                    <form method="POST" action="<?= e(url('actions/project_action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_project">
                                        <input type="hidden" name="project_id" value="<?= (int)$proj['project_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this project and all associated proposals?">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
