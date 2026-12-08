<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Monitor Payments – TalentAI Admin';
$pageHeading    = 'Monitor Payment Records';
$pageSubheading = 'Audit assignment payment records and update disbursement statuses when verified.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$payments = $pdo->query("
    SELECT pay.*, p.project_title, c.organisation_name, f.full_name AS freelancer_name
    FROM Payment pay
    INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    ORDER BY pay.payment_id DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Payment Ledger (<?= count($payments) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter payments...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Client &rarr; Freelancer</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Admin Override</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $pay): ?>
                    <tr>
                        <td>#<?= (int)$pay['payment_id'] ?></td>
                        <td><strong><?= e($pay['project_title']) ?></strong></td>
                        <td><?= e($pay['organisation_name']) ?> &rarr; <?= e($pay['freelancer_name']) ?></td>
                        <td><strong><?= e(format_money($pay['amount'])) ?></strong></td>
                        <td><?= e(format_date($pay['payment_date'], 'M j, Y H:i')) ?></td>
                        <td><span class="badge <?= e(status_badge_class($pay['payment_status'])) ?>"><?= e($pay['payment_status']) ?></span></td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/payment_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_update_payment">
                                <input type="hidden" name="payment_id" value="<?= (int)$pay['payment_id'] ?>">
                                <select name="payment_status" class="form-control" style="width:auto;padding:5px 8px;font-size:0.84rem;">
                                    <?php foreach (['Pending', 'Completed', 'Failed', 'Refunded'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $pay['payment_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
