<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My Payments – TalentAI';
$pageHeading    = 'Payment Records';
$pageSubheading = 'View completed and pending milestone disbursements retrieved via sp_get_freelancer_payments.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("CALL sp_get_freelancer_payments(?)");
$stmt->execute([$freelancerId]);
$payments = $stmt->fetchAll();
$stmt->closeCursor();

$completedTotal = 0.0;
$pendingTotal   = 0.0;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'Completed') {
        $completedTotal += (float)$p['amount'];
    } elseif ($p['payment_status'] === 'Pending') {
        $pendingTotal += (float)$p['amount'];
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid" style="grid-template-columns:repeat(3, minmax(0, 1fr));">
    <div class="kpi-card">
        <div class="kpi-label">Completed Payouts</div>
        <div class="kpi-value"><?= e(format_money($completedTotal)) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pending Confirmation</div>
        <div class="kpi-value"><?= e(format_money($pendingTotal)) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Payment Entries</div>
        <div class="kpi-value"><?= count($payments) ?></div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Disbursement History</h2>
    </div>
    <?php if (empty($payments)): ?>
        <div class="empty-state">No payment records available yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Project</th>
                        <th>Client</th>
                        <th>Assignment Status</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td>#<?= (int)$pay['payment_id'] ?></td>
                            <td><strong><?= e($pay['project_title']) ?></strong></td>
                            <td><?= e($pay['client_organisation']) ?></td>
                            <td><span class="badge <?= e(status_badge_class($pay['assignment_status'])) ?>"><?= e($pay['assignment_status']) ?></span></td>
                            <td><strong><?= e(format_money($pay['amount'])) ?></strong></td>
                            <td><?= e(format_date($pay['payment_date'], 'M j, Y H:i')) ?></td>
                            <td><span class="badge <?= e(status_badge_class($pay['payment_status'])) ?>"><?= e($pay['payment_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
