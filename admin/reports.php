<?php
/**
 * NexAI Admin Platform Reports, Monitoring & Payment Governance
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');
$pdo = get_db_connection();

$categoryStats = $pdo->query("SELECT * FROM vw_platform_category_stats ORDER BY total_budget_volume DESC")->fetchAll();
$projects      = $pdo->query("SELECT * FROM vw_client_project_summary ORDER BY created_at DESC")->fetchAll();
$proposals     = $pdo->query("
    SELECT p.*, pr.project_title, f.full_name AS freelancer_name, c.organisation_name
      FROM Proposal p
      JOIN Project pr ON p.project_id = pr.project_id
      JOIN Freelancer f ON p.freelancer_id = f.freelancer_id
      JOIN Client c ON pr.client_id = c.client_id
     ORDER BY p.submitted_at DESC
")->fetchAll();

$payStmt = $pdo->query("CALL sp_get_payment_history('ADMIN', 0)");
$payments = $payStmt->fetchAll();
$payStmt->closeCursor();

$reviews = $pdo->query("
    SELECT r.*, pr.project_title, c.organisation_name, f.full_name AS freelancer_name
      FROM Review r
      JOIN Project pr ON r.project_id = pr.project_id
      JOIN Client c ON r.client_id = c.client_id
      JOIN Freelancer f ON r.freelancer_id = f.freelancer_id
     ORDER BY r.created_at DESC
")->fetchAll();

$budgetChart = [
    'labels' => array_map(fn($r) => $r['service_category'], $categoryStats),
    'values' => array_map(fn($r) => (int) round((float) $r['total_budget_volume']), $categoryStats),
];

$pageTitle = 'Platform Reports';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content" data-tab-group>
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Platform Reports &amp; Activity Monitoring</h1>
                <p>Audit category revenue, projects, proposals, payment records, and peer reviews.</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">Print Report</button>
        </div>

        <!-- Category Summary + Canvas Chart -->
        <div class="grid-2 mb-3">
            <div class="card">
                <div class="card-header"><h2 class="card-title">AI Category Budget Volume (USD)</h2></div>
                <div class="chart-canvas-wrap">
                    <canvas width="480" height="230" data-bar-chart="<?= e(json_encode($budgetChart)) ?>"></canvas>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Category Performance Summary</h2></div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Category</th><th>Services</th><th>Projects</th><th>Proposals</th><th>Budget Volume</th></tr></thead>
                        <tbody>
                        <?php foreach ($categoryStats as $cs): ?>
                            <tr>
                                <td><strong><?= e($cs['service_category']) ?></strong></td>
                                <td><?= (int) $cs['total_services'] ?></td>
                                <td><?= (int) $cs['total_projects'] ?></td>
                                <td><?= (int) $cs['total_proposals'] ?></td>
                                <td><strong><?= e(format_currency($cs['total_budget_volume'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-bar no-print">
            <button type="button" class="tab-btn active" data-tab-target="rep-projects">Projects (<?= count($projects) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="rep-proposals">Proposals (<?= count($proposals) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="rep-payments">Payments (<?= count($payments) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="rep-reviews">Reviews (<?= count($reviews) ?>)</button>
        </div>

        <!-- Tab 1: Projects -->
        <div id="rep-projects" class="tab-panel active card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Project</th><th>Client</th><th>Budget</th><th>Proposals</th><th>Assigned Freelancer</th><th>Status</th><th>Update</th></tr></thead>
                    <tbody>
                    <?php foreach ($projects as $pr): ?>
                        <tr>
                            <td><strong><?= e($pr['project_title']) ?></strong><br><small class="text-muted"><?= e($pr['service_name']) ?></small></td>
                            <td><?= e($pr['organisation_name']) ?></td>
                            <td><?= e(format_currency($pr['budget'])) ?></td>
                            <td><?= (int) $pr['proposal_count'] ?></td>
                            <td><?= e($pr['assigned_freelancer_name'] ?: 'Unassigned') ?></td>
                            <td><?= status_badge($pr['project_status']) ?></td>
                            <td>
                                <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST" style="display:flex; gap:0.35rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_project_status">
                                    <input type="hidden" name="project_id" value="<?= (int) $pr['project_id'] ?>">
                                    <select name="project_status" class="form-select" style="padding:0.3rem 0.5rem; font-size:0.8rem;">
                                        <?php foreach (['OPEN', 'IN_PROGRESS', 'COMPLETED', 'ON_HOLD', 'CANCELLED'] as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $pr['project_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Set</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Proposals -->
        <div id="rep-proposals" class="tab-panel card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Project</th><th>Client</th><th>Freelancer</th><th>Bid</th><th>Timeline</th><th>Status</th><th>Submitted</th></tr></thead>
                    <tbody>
                    <?php foreach ($proposals as $prop): ?>
                        <tr>
                            <td><strong><?= e($prop['project_title']) ?></strong></td>
                            <td><?= e($prop['organisation_name']) ?></td>
                            <td><?= e($prop['freelancer_name']) ?></td>
                            <td><strong><?= e(format_currency($prop['proposed_amount'])) ?></strong></td>
                            <td><?= (int) $prop['estimated_days'] ?> days</td>
                            <td><?= status_badge($prop['proposal_status']) ?></td>
                            <td class="text-small text-muted"><?= e(format_date($prop['submitted_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 3: Payments -->
        <div id="rep-payments" class="tab-panel card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Ref</th><th>Project</th><th>Client &rarr; Freelancer</th><th>Amount</th><th>Method</th><th>Status</th><th>Update Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td><code><?= e($pay['transaction_ref']) ?></code></td>
                            <td><strong><?= e($pay['project_title']) ?></strong></td>
                            <td class="text-small"><?= e($pay['organisation_name']) ?> &rarr; <?= e($pay['freelancer_name']) ?></td>
                            <td><strong><?= e(format_currency($pay['amount'])) ?></strong></td>
                            <td><?= e($pay['payment_method']) ?></td>
                            <td><?= status_badge($pay['payment_status']) ?></td>
                            <td>
                                <form action="<?= e(base_url('actions/payment_action.php')) ?>" method="POST" style="display:flex; gap:0.35rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_payment_status">
                                    <input type="hidden" name="payment_id" value="<?= (int) $pay['payment_id'] ?>">
                                    <select name="payment_status" class="form-select" style="padding:0.3rem 0.5rem; font-size:0.8rem;">
                                        <?php foreach (['PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'] as $pst): ?>
                                            <option value="<?= e($pst) ?>" <?= $pay['payment_status'] === $pst ? 'selected' : '' ?>><?= e($pst) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 4: Reviews -->
        <div id="rep-reviews" class="tab-panel card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Project</th><th>Reviewer</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td><strong><?= e($rev['project_title']) ?></strong></td>
                            <td class="text-small">
                                <span class="badge badge-primary"><?= e($rev['reviewer_type']) ?></span>
                                <?= $rev['reviewer_type'] === 'CLIENT' ? e($rev['organisation_name']) : e($rev['freelancer_name']) ?>
                            </td>
                            <td style="color:#f59e0b;"><?= str_repeat('&#9733;', (int) $rev['rating']) ?></td>
                            <td class="text-small"><?= e($rev['comment']) ?></td>
                            <td class="text-small text-muted"><?= e(format_date($rev['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
