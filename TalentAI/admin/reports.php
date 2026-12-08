<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Platform Reports – TalentAI Admin';
$pageHeading    = 'Platform Analytics & Reports';
$pageSubheading = 'Aggregated insights generated directly from MySQL tables, views, and user-defined functions.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

// Projects and budget by AI service category
$categoryStats = $pdo->query("
    SELECT s.service_category,
           COUNT(DISTINCT p.project_id) AS project_count,
           COALESCE(SUM(p.budget), 0) AS total_budget,
           COALESCE(AVG(p.budget), 0) AS avg_budget
    FROM Service s
    LEFT JOIN Project p ON s.service_id = p.service_id
    GROUP BY s.service_category
    ORDER BY project_count DESC, total_budget DESC
")->fetchAll();

// Top freelancers by confirmed earnings and rating
$topFreelancers = $pdo->query("
    SELECT f.freelancer_id, f.full_name, f.country,
           fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
           COUNT(DISTINCT a.assignment_id) AS assignment_count,
           COALESCE(SUM(CASE WHEN pay.payment_status = 'Completed' THEN pay.amount ELSE 0 END), 0) AS total_earned
    FROM Freelancer f
    LEFT JOIN Proposal pr ON f.freelancer_id = pr.freelancer_id
    LEFT JOIN Assignment a ON pr.proposal_id = a.proposal_id
    LEFT JOIN Payment pay ON a.assignment_id = pay.assignment_id
    GROUP BY f.freelancer_id, f.full_name, f.country
    ORDER BY total_earned DESC, avg_rating DESC
    LIMIT 10
")->fetchAll();

// Payment summary view
$paymentSummary = $pdo->query("SELECT * FROM vw_assignment_payment_summary ORDER BY assignment_id DESC")->fetchAll();

// Revenue by month and category via stored procedure sp_payment_revenue_report
$defaultFrom = date('Y-m-d', strtotime('-12 months'));
$defaultTo   = date('Y-m-d');
$fromDate    = trim($_GET['from'] ?? $defaultFrom);
$toDate      = trim($_GET['to'] ?? $defaultTo);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = $defaultFrom;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = $defaultTo;
}
$revStmt = $pdo->prepare("CALL sp_payment_revenue_report(?, ?)");
$revStmt->execute([$fromDate, $toDate]);
$revenueReport = $revStmt->fetchAll();
$revStmt->closeCursor();

require __DIR__ . '/../includes/header.php';
?>

<div class="grid-2">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Demand by AI Category</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Category</th><th>Projects</th><th>Total Budget</th><th>Avg Budget</th></tr></thead>
                <tbody>
                    <?php foreach ($categoryStats as $cs): ?>
                        <tr>
                            <td><strong><?= e($cs['service_category']) ?></strong></td>
                            <td><?= (int)$cs['project_count'] ?></td>
                            <td><?= e(format_money($cs['total_budget'])) ?></td>
                            <td><?= e(format_money($cs['avg_budget'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Top AI Specialists</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Freelancer</th><th>Assignments</th><th>Rating</th><th>Completed Earnings</th></tr></thead>
                <tbody>
                    <?php foreach ($topFreelancers as $tf): ?>
                        <tr>
                            <td>
                                <strong><?= e($tf['full_name']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;"><?= e($tf['country']) ?></div>
                            </td>
                            <td><?= (int)$tf['assignment_count'] ?></td>
                            <td><?= $tf['avg_rating'] > 0 ? number_format((float)$tf['avg_rating'], 1) . ' / 5' : '—' ?></td>
                            <td><strong><?= e(format_money($tf['total_earned'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Assignment Payment Settlement Report (<code>vw_assignment_payment_summary</code>)</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Assignment</th>
                    <th>Project</th>
                    <th>Client</th>
                    <th>Freelancer</th>
                    <th>Agreed Amount</th>
                    <th>Completed Paid</th>
                    <th>Remaining</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($paymentSummary as $ps): ?>
                    <tr>
                        <td>#<?= (int)$ps['assignment_id'] ?></td>
                        <td><strong><?= e($ps['project_title']) ?></strong></td>
                        <td><?= e($ps['organisation_name']) ?></td>
                        <td><?= e($ps['freelancer_name']) ?></td>
                        <td><?= e(format_money($ps['agreed_amount'])) ?></td>
                        <td><?= e(format_money($ps['total_completed_paid'])) ?></td>
                        <td><?= e(format_money($ps['remaining_balance'])) ?></td>
                        <td><span class="badge <?= e(status_badge_class($ps['assignment_status'])) ?>"><?= e($ps['assignment_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Revenue by month and category (<code>sp_payment_revenue_report</code>)</h2>
        <form method="GET" action="<?= e(url('admin/reports.php')) ?>" class="inline-form">
            <label for="fromDate" class="form-label" style="margin:0;">From</label>
            <input type="date" id="fromDate" name="from" class="form-control" style="width:auto;padding:6px 10px;" value="<?= e($fromDate) ?>">
            <label for="toDate" class="form-label" style="margin:0;">To</label>
            <input type="date" id="toDate" name="to" class="form-control" style="width:auto;padding:6px 10px;" value="<?= e($toDate) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>
    <?php if (empty($revenueReport)): ?>
        <div class="empty-state">No payment records found in the selected date range.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Service Category</th>
                        <th>Payments</th>
                        <th>Completed Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($revenueReport as $rr): ?>
                        <tr>
                            <td><strong><?= e($rr['payment_month']) ?></strong></td>
                            <td><?= e($rr['service_category']) ?></td>
                            <td><?= (int)$rr['payment_count'] ?></td>
                            <td><strong><?= e(format_money($rr['completed_revenue'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
