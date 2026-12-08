<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My Assignments – TalentAI';
$pageHeading    = 'My Project Assignments';
$pageSubheading = 'Track active engagements, submit deliverables for review, and monitor agreed amounts.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("
    SELECT v.*, p.deadline, p.project_status
    FROM vw_assignment_payment_summary v
    INNER JOIN Project p ON v.project_id = p.project_id
    WHERE v.freelancer_id = ?
    ORDER BY v.assignment_id DESC
");
$stmt->execute([$freelancerId]);
$assignments = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Assignments (<?= count($assignments) ?>)</h2>
    </div>

    <?php if (empty($assignments)): ?>
        <div class="empty-state">No project assignments yet. Once a client accepts your proposal, it appears here.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Project &amp; Client</th>
                        <th>Agreed</th>
                        <th>Paid</th>
                        <th>Assigned Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $as): ?>
                        <tr>
                            <td>#<?= (int)$as['assignment_id'] ?></td>
                            <td>
                                <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$as['project_id'])) ?>">
                                    <strong><?= e($as['project_title']) ?></strong>
                                </a>
                                <div class="text-muted" style="font-size:0.8rem;"><?= e($as['organisation_name']) ?> &middot; Due <?= e(format_date($as['deadline'])) ?></div>
                            </td>
                            <td><?= e(format_money($as['agreed_amount'])) ?></td>
                            <td><?= e(format_money($as['total_completed_paid'])) ?></td>
                            <td><?= e(format_date($as['assigned_date'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($as['assignment_status'])) ?>"><?= e($as['assignment_status']) ?></span></td>
                            <td>
                                <?php if ($as['assignment_status'] === 'Active'): ?>
                                    <form method="POST" action="<?= e(url('actions/assignment_action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="submit_for_review">
                                        <input type="hidden" name="assignment_id" value="<?= (int)$as['assignment_id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Mark In Review</button>
                                    </form>
                                <?php elseif ($as['assignment_status'] === 'Completed'): ?>
                                    <a href="<?= e(url('freelancer/reviews.php')) ?>" class="btn btn-outline-dark btn-sm">Review Client</a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.84rem;">Awaiting client</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
