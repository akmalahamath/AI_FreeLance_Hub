<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Manage Assignments – TalentAI';
$pageHeading    = 'Manage Project Assignments';
$pageSubheading = 'Update assignment progress and track agreed contract totals vs confirmed payments.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("
    SELECT * FROM vw_assignment_payment_summary
    WHERE client_id = ?
    ORDER BY assignment_id DESC
");
$stmt->execute([$clientId]);
$assignments = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Assignments (<?= count($assignments) ?>)</h2>
        <a href="<?= e(url('client/payments.php')) ?>" class="btn btn-outline-dark btn-sm">Manage Payments</a>
    </div>

    <?php if (empty($assignments)): ?>
        <div class="empty-state">No assignments yet. Accept a proposal to create an assignment.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Project</th>
                        <th>Assigned Freelancer</th>
                        <th>Agreed</th>
                        <th>Paid</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $as): ?>
                        <tr>
                            <td>#<?= (int)$as['assignment_id'] ?></td>
                            <td>
                                <a href="<?= e(url('client/project-details.php?id=' . (int)$as['project_id'])) ?>">
                                    <strong><?= e($as['project_title']) ?></strong>
                                </a>
                                <div class="text-muted" style="font-size:0.8rem;">Assigned <?= e(format_date($as['assigned_date'])) ?></div>
                            </td>
                            <td><?= e($as['freelancer_name']) ?></td>
                            <td><?= e(format_money($as['agreed_amount'])) ?></td>
                            <td><?= e(format_money($as['total_completed_paid'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($as['assignment_status'])) ?>"><?= e($as['assignment_status']) ?></span></td>
                            <td>
                                <form method="POST" action="<?= e(url('actions/assignment_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_assignment_status">
                                    <input type="hidden" name="assignment_id" value="<?= (int)$as['assignment_id'] ?>">
                                    <select name="assignment_status" class="form-control" style="width:auto;padding:6px 10px;font-size:0.85rem;">
                                        <?php foreach (['Active', 'In Review', 'Completed', 'Cancelled'] as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $as['assignment_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
