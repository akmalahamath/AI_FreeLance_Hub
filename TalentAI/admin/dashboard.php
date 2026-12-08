<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Admin Dashboard – TalentAI';
$pageHeading    = 'Platform Administration';
$pageSubheading = 'Real-time marketplace metrics, catalog governance, and activity oversight.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stats = [
    'freelancers' => (int)$pdo->query("SELECT COUNT(*) FROM Freelancer")->fetchColumn(),
    'clients'     => (int)$pdo->query("SELECT COUNT(*) FROM Client")->fetchColumn(),
    'projects'    => (int)$pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn(),
    'proposals'   => (int)$pdo->query("SELECT COUNT(*) FROM Proposal")->fetchColumn(),
    'assignments' => (int)$pdo->query("SELECT COUNT(*) FROM Assignment")->fetchColumn(),
    'payments_ct' => (int)$pdo->query("SELECT COUNT(*) FROM Payment")->fetchColumn(),
    'paid_sum'    => (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE payment_status = 'Completed'")->fetchColumn(),
    'skills'      => (int)$pdo->query("SELECT COUNT(*) FROM Skill")->fetchColumn(),
    'services'    => (int)$pdo->query("SELECT COUNT(*) FROM Service")->fetchColumn(),
    'reviews'     => (int)$pdo->query("SELECT COUNT(*) FROM Review")->fetchColumn(),
    'open_disputes'=> (int)$pdo->query("SELECT COUNT(*) FROM Dispute WHERE dispute_status IN ('Open', 'Under Review')")->fetchColumn(),
];

$recentProjects = $pdo->query("
    SELECT project_id, project_title, organisation_name, service_name, budget, project_status, proposal_count
    FROM vw_client_project_summary
    ORDER BY project_id DESC
    LIMIT 6
")->fetchAll();

$recentPayments = $pdo->query("
    SELECT pay.payment_id, pay.amount, pay.payment_date, pay.payment_status, p.project_title, f.full_name AS freelancer_name
    FROM Payment pay
    INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    ORDER BY pay.payment_id DESC
    LIMIT 6
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid" style="grid-template-columns:repeat(3, minmax(0, 1fr));">
    <div class="kpi-card">
        <div class="kpi-label">Total Freelancers</div>
        <div class="kpi-value"><?= $stats['freelancers'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('admin/manage-freelancers.php')) ?>">Manage accounts &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Clients</div>
        <div class="kpi-value"><?= $stats['clients'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('admin/manage-clients.php')) ?>">Manage organizations &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Projects</div>
        <div class="kpi-value"><?= $stats['projects'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('admin/manage-projects.php')) ?>">Monitor projects &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Proposals</div>
        <div class="kpi-value"><?= $stats['proposals'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('admin/manage-proposals.php')) ?>">Monitor proposals &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Assignments</div>
        <div class="kpi-value"><?= $stats['assignments'] ?></div>
        <div class="kpi-sub"><?= $stats['skills'] ?> skills &middot; <?= $stats['services'] ?> services</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Payments (<?= $stats['payments_ct'] ?>)</div>
        <div class="kpi-value"><?= e(format_money($stats['paid_sum'])) ?></div>
        <div class="kpi-sub"><a href="<?= e(url('admin/manage-payments.php')) ?>">View payment ledger &rarr;</a></div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Catalog &amp; Governance Shortcuts</h2>
    </div>
    <div class="table-actions">
        <a href="<?= e(url('admin/manage-skills.php')) ?>" class="btn btn-primary btn-sm">Manage AI Skills</a>
        <a href="<?= e(url('admin/manage-services.php')) ?>" class="btn btn-primary btn-sm">Manage AI Services</a>
        <a href="<?= e(url('admin/manage-reviews.php')) ?>" class="btn btn-outline-dark btn-sm">Monitor Reviews (<?= $stats['reviews'] ?>)</a>
        <a href="<?= e(url('admin/manage-disputes.php')) ?>" class="btn btn-outline-dark btn-sm">Manage Disputes (<?= $stats['open_disputes'] ?> active)</a>
        <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline-dark btn-sm">View Platform Reports</a>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Recent Projects</h2>
            <a href="<?= e(url('admin/manage-projects.php')) ?>" class="btn btn-outline-dark btn-sm">All Projects</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Project</th><th>Client</th><th>Budget</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($recentProjects as $rp): ?>
                        <tr>
                            <td><strong><?= e($rp['project_title']) ?></strong></td>
                            <td><?= e($rp['organisation_name']) ?></td>
                            <td><?= e(format_money($rp['budget'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($rp['project_status'])) ?>"><?= e($rp['project_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Recent Payments</h2>
            <a href="<?= e(url('admin/manage-payments.php')) ?>" class="btn btn-outline-dark btn-sm">All Payments</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Project</th><th>Freelancer</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($recentPayments as $pay): ?>
                        <tr>
                            <td><strong><?= e($pay['project_title']) ?></strong></td>
                            <td><?= e($pay['freelancer_name']) ?></td>
                            <td><?= e(format_money($pay['amount'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($pay['payment_status'])) ?>"><?= e($pay['payment_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
