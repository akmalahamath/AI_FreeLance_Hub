<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Client Payments – TalentAI';
$pageHeading    = 'Assignment Payments';
$pageSubheading = 'Record milestone payments (Pending) and explicitly confirm them when disbursement completes.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$assignStmt = $pdo->prepare("
    SELECT assignment_id, project_title, freelancer_name, agreed_amount, remaining_balance, assignment_status
    FROM vw_assignment_payment_summary
    WHERE client_id = ? AND assignment_status <> 'Cancelled'
    ORDER BY assignment_id DESC
");
$assignStmt->execute([$clientId]);
$eligibleAssignments = $assignStmt->fetchAll();

$payStmt = $pdo->prepare("
    SELECT pay.*, p.project_title, f.full_name AS freelancer_name, a.assignment_status
    FROM Payment pay
    INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    WHERE p.client_id = ?
    ORDER BY pay.payment_id DESC
");
$payStmt->execute([$clientId]);
$payments = $payStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="grid-2">
    <div class="form-card">
        <h2 class="panel-title mb-2">Create Payment Record</h2>
        <?php if (empty($eligibleAssignments)): ?>
            <div class="empty-state">No active or completed assignments available for payment recording.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(url('actions/payment_action.php')) ?>" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_payment">

                <div class="form-group">
                    <label class="form-label" for="assignmentId">Assignment <span class="required">*</span></label>
                    <select id="assignmentId" name="assignment_id" class="form-control" data-label="Assignment" required>
                        <option value="">-- Select Assignment --</option>
                        <?php foreach ($eligibleAssignments as $ea): ?>
                            <option value="<?= (int)$ea['assignment_id'] ?>">
                                #<?= (int)$ea['assignment_id'] ?> · <?= e($ea['project_title']) ?> (<?= e($ea['freelancer_name']) ?> · Bal: <?= e(format_money($ea['remaining_balance'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="amount">Payment Amount (USD) <span class="required">*</span></label>
                    <input type="number" id="amount" name="amount" class="form-control" data-label="Payment Amount" step="0.01" min="1" placeholder="e.g., 2500.00" required>
                    <span class="form-hint">New payments are recorded as <strong>Pending</strong> until explicitly confirmed.</span>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-primary">Record Pending Payment</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Payment Records (<?= count($payments) ?>)</h2>
        </div>
        <?php if (empty($payments)): ?>
            <div class="empty-state">No payments recorded yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Project &amp; Freelancer</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $pay): ?>
                            <tr>
                                <td>#<?= (int)$pay['payment_id'] ?></td>
                                <td>
                                    <strong><?= e($pay['project_title']) ?></strong>
                                    <div class="text-muted" style="font-size:0.8rem;"><?= e($pay['freelancer_name']) ?> &middot; <?= e(format_date($pay['payment_date'])) ?></div>
                                </td>
                                <td><strong><?= e(format_money($pay['amount'])) ?></strong></td>
                                <td><span class="badge <?= e(status_badge_class($pay['payment_status'])) ?>"><?= e($pay['payment_status']) ?></span></td>
                                <td>
                                    <?php if ($pay['payment_status'] === 'Pending'): ?>
                                        <div class="table-actions">
                                            <form method="POST" action="<?= e(url('actions/payment_action.php')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="confirm_payment">
                                                <input type="hidden" name="payment_id" value="<?= (int)$pay['payment_id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm" data-confirm="Confirm this payment as Completed?">Confirm</button>
                                            </form>
                                            <form method="POST" action="<?= e(url('actions/payment_action.php')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel_payment">
                                                <input type="hidden" name="payment_id" value="<?= (int)$pay['payment_id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Mark Failed</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:0.84rem;">Settled</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
