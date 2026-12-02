<?php
/**
 * NexAI Client Payments & Milestone Release Page
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

// Assignments owned by client that can receive payments
$assignStmt = $pdo->prepare("
    SELECT a.assignment_id, a.assignment_status, pr.project_title,
           f.full_name AS freelancer_name, prop.proposed_amount,
           fn_total_assignment_payments(a.assignment_id) AS paid_amount
      FROM Assignment a
      JOIN Proposal prop ON a.proposal_id = prop.proposal_id
      JOIN Project pr ON a.project_id = pr.project_id
      JOIN Freelancer f ON prop.freelancer_id = f.freelancer_id
     WHERE pr.client_id = ?
       AND a.assignment_status <> 'CANCELLED'
     ORDER BY a.assigned_date DESC
");
$assignStmt->execute([$clientId]);
$assignments = $assignStmt->fetchAll();

// Payment history via Stored Procedure sp_get_payment_history
$payStmt = $pdo->prepare("CALL sp_get_payment_history('CLIENT', ?)");
$payStmt->execute([$clientId]);
$payments = $payStmt->fetchAll();
$payStmt->closeCursor();

$pageTitle = 'Client Payments';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Project Payments &amp; Escrow Releases</h1>
                <p>Record milestone payments to assigned AI freelancers and audit transaction references.</p>
            </div>
        </div>

        <div class="grid-2 mb-3">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Release / Record Milestone Payment</h2></div>
                <?php if (empty($assignments)): ?>
                    <p class="text-muted text-small" style="margin:0;">Accept a freelancer proposal to create an assignment before recording payments.</p>
                <?php else: ?>
                    <form action="<?= e(base_url('actions/payment_action.php')) ?>" method="POST" data-validate novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create_payment">
                        <div class="form-group">
                            <label class="form-label" for="assignment_id">Project Assignment</label>
                            <select id="assignment_id" name="assignment_id" class="form-select" required>
                                <?php foreach ($assignments as $as): ?>
                                    <?php $remaining = max(0, (float) $as['proposed_amount'] - (float) $as['paid_amount']); ?>
                                    <option value="<?= (int) $as['assignment_id'] ?>">
                                        <?= e($as['project_title']) ?> — <?= e($as['freelancer_name']) ?> (Remaining: <?= e(format_currency($remaining)) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="amount">Amount (USD)</label>
                                <input type="number" id="amount" name="amount" class="form-control" min="1" step="0.01" data-positive required placeholder="e.g. 1500">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="payment_method">Payment Method</label>
                                <select id="payment_method" name="payment_method" class="form-select">
                                    <option value="Escrow Release">Escrow Release</option>
                                    <option value="Card">Card</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="PayPal">PayPal</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="notes">Milestone Notes</label>
                            <input type="text" id="notes" name="notes" class="form-control" placeholder="e.g. Milestone 2: Model validation & API delivery">
                        </div>
                        <input type="hidden" name="payment_status" value="COMPLETED">
                        <button type="submit" class="btn btn-primary btn-sm">Confirm &amp; Record Payment</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Assignment Payment Balances</h2></div>
                <?php if (empty($assignments)): ?>
                    <p class="text-muted text-small" style="margin:0;">No active assignments.</p>
                <?php else: ?>
                    <?php foreach ($assignments as $as): ?>
                        <?php $pct = $as['proposed_amount'] > 0 ? min(100, round(($as['paid_amount'] / $as['proposed_amount']) * 100)) : 0; ?>
                        <div style="padding:0.65rem 0; border-bottom:1px solid #f1f5f9;">
                            <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                                <strong><?= e($as['project_title']) ?></strong>
                                <span><?= e(format_currency($as['paid_amount'])) ?> / <?= e(format_currency($as['proposed_amount'])) ?></span>
                            </div>
                            <div class="progress-track mt-1">
                                <div class="progress-fill" style="width:<?= (int) $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Payment Transaction History</h2></div>
            <?php if (empty($payments)): ?>
                <p class="text-muted text-small" style="margin:0;">No payment transactions found.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Project</th>
                                <th>Freelancer</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($payments as $pay): ?>
                            <tr>
                                <td><code><?= e($pay['transaction_ref']) ?></code></td>
                                <td><strong><?= e($pay['project_title']) ?></strong><br><small class="text-muted"><?= e($pay['notes']) ?></small></td>
                                <td><?= e($pay['freelancer_name']) ?></td>
                                <td><strong><?= e(format_currency($pay['amount'])) ?></strong></td>
                                <td><?= e($pay['payment_method']) ?></td>
                                <td><?= status_badge($pay['payment_status']) ?></td>
                                <td class="text-small text-muted"><?= e(format_date($pay['payment_date'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
