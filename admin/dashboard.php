<?php
/**
 * NexAI Admin Dashboard — Real-Time Platform Metrics & Visualizations
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');
$pdo = get_db_connection();

$kpis = [
    'freelancers'   => (int) $pdo->query("SELECT COUNT(*) FROM Freelancer")->fetchColumn(),
    'clients'       => (int) $pdo->query("SELECT COUNT(*) FROM Client")->fetchColumn(),
    'projects'      => (int) $pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn(),
    'proposals'     => (int) $pdo->query("SELECT COUNT(*) FROM Proposal")->fetchColumn(),
    'assignments'   => (int) $pdo->query("SELECT COUNT(*) FROM Assignment")->fetchColumn(),
    'paid_revenue'  => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE payment_status = 'COMPLETED'")->fetchColumn(),
    'pending_pay'   => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE payment_status = 'PENDING'")->fetchColumn(),
    'reviews'       => (int) $pdo->query("SELECT COUNT(*) FROM Review")->fetchColumn(),
];

// Chart 1: Project Status Breakdown
$statusRows = $pdo->query("SELECT project_status, COUNT(*) AS cnt FROM Project GROUP BY project_status ORDER BY cnt DESC")->fetchAll();
$statusChart = [
    'labels' => array_map(fn($r) => ucwords(strtolower(str_replace('_', ' ', $r['project_status']))), $statusRows),
    'values' => array_map(fn($r) => (int) $r['cnt'], $statusRows),
];

// Chart 2: AI Category Demand from vw_platform_category_stats
$catRows = $pdo->query("SELECT service_category, total_projects FROM vw_platform_category_stats ORDER BY total_projects DESC LIMIT 6")->fetchAll();
$catChart = [
    'labels' => array_map(fn($r) => $r['service_category'], $catRows),
    'values' => array_map(fn($r) => (int) $r['total_projects'], $catRows),
];

// Recent projects & payments
$recentProjects = $pdo->query("SELECT * FROM vw_client_project_summary ORDER BY created_at DESC LIMIT 6")->fetchAll();
$payStmt = $pdo->query("CALL sp_get_payment_history('ADMIN', 0)");
$recentPayments = array_slice($payStmt->fetchAll(), 0, 6);
$payStmt->closeCursor();

$pageTitle = 'Admin Dashboard';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Administrator Control Center</h1>
                <p>Live platform intelligence across freelancers, clients, AI projects, escrow payments, and reviews.</p>
            </div>
            <div style="display:flex; gap:0.65rem;">
                <a href="<?= e(base_url('admin/skills.php')) ?>" class="btn btn-outline btn-sm">Manage Skills</a>
                <a href="<?= e(base_url('admin/reports.php')) ?>" class="btn btn-primary btn-sm">Full Reports</a>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div><div class="kpi-label">Total Freelancers</div><div class="kpi-num"><?= $kpis['freelancers'] ?></div></div>
                <div class="icon-chip"><?= icon('users', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Total Clients</div><div class="kpi-num"><?= $kpis['clients'] ?></div></div>
                <div class="icon-chip icon-chip-purple"><?= icon('briefcase', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Total Projects</div><div class="kpi-num"><?= $kpis['projects'] ?></div></div>
                <div class="icon-chip"><?= icon('cpu', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Total Proposals</div><div class="kpi-num"><?= $kpis['proposals'] ?></div></div>
                <div class="icon-chip icon-chip-purple"><?= icon('file', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Total Assignments</div><div class="kpi-num"><?= $kpis['assignments'] ?></div></div>
                <div class="icon-chip"><?= icon('check', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Completed Payouts</div><div class="kpi-num"><?= e(format_currency($kpis['paid_revenue'])) ?></div></div>
                <div class="icon-chip icon-chip-purple"><?= icon('dollar', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Pending Payments</div><div class="kpi-num"><?= e(format_currency($kpis['pending_pay'])) ?></div></div>
                <div class="icon-chip"><?= icon('chart', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div><div class="kpi-label">Verified Reviews</div><div class="kpi-num"><?= $kpis['reviews'] ?></div></div>
                <div class="icon-chip icon-chip-purple"><?= icon('star', 20) ?></div>
            </div>
        </div>

        <div class="grid-2 mb-3">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Projects by Status</h2></div>
                <div class="chart-canvas-wrap">
                    <canvas width="480" height="230" data-bar-chart="<?= e(json_encode($statusChart)) ?>"></canvas>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Projects by AI Category</h2></div>
                <div class="chart-canvas-wrap">
                    <canvas width="480" height="230" data-bar-chart="<?= e(json_encode($catChart)) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Projects</h2>
                    <a href="<?= e(base_url('admin/reports.php')) ?>" class="text-small">Monitor All</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Project</th><th>Client</th><th>Budget</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentProjects as $rp): ?>
                            <tr>
                                <td><strong><?= e($rp['project_title']) ?></strong><br><small class="text-muted"><?= e($rp['service_category']) ?></small></td>
                                <td class="text-small"><?= e($rp['organisation_name']) ?></td>
                                <td><?= e(format_currency($rp['budget'])) ?></td>
                                <td><?= status_badge($rp['project_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Latest Payment Activity</h2>
                    <a href="<?= e(base_url('admin/reports.php')) ?>" class="text-small">Manage Payments</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Ref</th><th>Project</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentPayments as $pay): ?>
                            <tr>
                                <td><code><?= e($pay['transaction_ref']) ?></code></td>
                                <td class="text-small"><strong><?= e($pay['project_title']) ?></strong><br><?= e($pay['freelancer_name']) ?></td>
                                <td><strong><?= e(format_currency($pay['amount'])) ?></strong></td>
                                <td><?= status_badge($pay['payment_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
