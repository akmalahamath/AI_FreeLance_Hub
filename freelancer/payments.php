<?php
/**
 * NexAI Freelancer Payments & Client Reviews Page
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');
$pdo = get_db_connection();
$freelancerId = current_user()['id'];

// Call Stored Procedure sp_get_payment_history
$payStmt = $pdo->prepare("CALL sp_get_payment_history('FREELANCER', ?)");
$payStmt->execute([$freelancerId]);
$payments = $payStmt->fetchAll();
$payStmt->closeCursor();

$totalCompleted = 0.0;
$totalPending   = 0.0;
foreach ($payments as $pay) {
    if ($pay['payment_status'] === 'COMPLETED') $totalCompleted += (float) $pay['amount'];
    if ($pay['payment_status'] === 'PENDING')   $totalPending += (float) $pay['amount'];
}

// Client reviews received
$revStmt = $pdo->prepare("
    SELECT r.*, pr.project_title, c.organisation_name, c.contact_name
      FROM Review r
      JOIN Project pr ON r.project_id = pr.project_id
      JOIN Client c ON r.client_id = c.client_id
     WHERE r.freelancer_id = ? AND r.reviewer_type = 'CLIENT'
     ORDER BY r.created_at DESC
");
$revStmt->execute([$freelancerId]);
$receivedReviews = $revStmt->fetchAll();

// Completed projects eligible for Freelancer -> Client review
$eligibleStmt = $pdo->prepare("
    SELECT pr.project_id, pr.project_title, c.organisation_name
      FROM Assignment a
      JOIN Proposal prop ON a.proposal_id = prop.proposal_id
      JOIN Project pr ON a.project_id = pr.project_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE prop.freelancer_id = ?
       AND a.assignment_status = 'COMPLETED'
       AND NOT EXISTS (
           SELECT 1 FROM Review r WHERE r.project_id = pr.project_id AND r.reviewer_type = 'FREELANCER'
       )
");
$eligibleStmt->execute([$freelancerId]);
$eligibleForReview = $eligibleStmt->fetchAll();

$pageTitle = 'Payments & Reviews';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Payment Records &amp; Client Reviews</h1>
                <p>Monitor milestone payouts and review verified feedback from clients.</p>
            </div>
        </div>

        <div class="kpi-grid" style="grid-template-columns:repeat(3, minmax(0, 1fr));">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Completed Payouts</div>
                    <div class="kpi-num"><?= e(format_currency($totalCompleted)) ?></div>
                </div>
                <div class="icon-chip"><?= icon('dollar', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Pending Escrow</div>
                    <div class="kpi-num"><?= e(format_currency($totalPending)) ?></div>
                </div>
                <div class="icon-chip icon-chip-purple"><?= icon('file', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Client Reviews</div>
                    <div class="kpi-num"><?= count($receivedReviews) ?></div>
                </div>
                <div class="icon-chip"><?= icon('star', 20) ?></div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h2 class="card-title">Payment History</h2>
            </div>
            <?php if (empty($payments)): ?>
                <p class="text-muted text-small" style="margin:0;">No payment transactions recorded yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Project</th>
                                <th>Client</th>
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
                                <td><?= e($pay['organisation_name']) ?></td>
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

        <div class="grid-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Reviews Received from Clients</h2></div>
                <?php if (empty($receivedReviews)): ?>
                    <p class="text-muted text-small" style="margin:0;">No client reviews received yet.</p>
                <?php else: ?>
                    <?php foreach ($receivedReviews as $rev): ?>
                        <div style="padding:0.75rem 0; border-bottom:1px solid #f1f5f9;">
                            <div style="color:#f59e0b;"><?= str_repeat('&#9733;', (int) $rev['rating']) ?></div>
                            <p class="text-small mt-1 mb-1">&ldquo;<?= e($rev['comment']) ?>&rdquo;</p>
                            <div class="text-muted text-small"><?= e($rev['organisation_name']) ?> &middot; <?= e($rev['project_title']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Rate a Completed Client Project</h2></div>
                <?php if (empty($eligibleForReview)): ?>
                    <p class="text-muted text-small" style="margin:0;">All completed projects have been reviewed.</p>
                <?php else: ?>
                    <form action="<?= e(base_url('actions/review_action.php')) ?>" method="POST" data-validate novalidate>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="project_id">Completed Project</label>
                            <select id="project_id" name="project_id" class="form-select" required>
                                <?php foreach ($eligibleForReview as $ep): ?>
                                    <option value="<?= (int) $ep['project_id'] ?>"><?= e($ep['project_title']) ?> (<?= e($ep['organisation_name']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="rating">Rating (1 to 5)</label>
                            <select id="rating" name="rating" class="form-select" required>
                                <option value="5">5 - Excellent collaboration</option>
                                <option value="4">4 - Good experience</option>
                                <option value="3">3 - Satisfactory</option>
                                <option value="2">2 - Below expectations</option>
                                <option value="1">1 - Poor</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="comment">Review Comment</label>
                            <textarea id="comment" name="comment" class="form-textarea" rows="3" required placeholder="Share feedback on communication, clarity of requirements, and payment timeliness..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Submit Client Review</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
