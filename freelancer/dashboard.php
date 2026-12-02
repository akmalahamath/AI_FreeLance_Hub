<?php
/**
 * NexAI Freelancer Dashboard
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');
$pdo = get_db_connection();
$freelancerId = current_user()['id'];

// Summary metrics from vw_freelancer_summary
$sumStmt = $pdo->prepare("SELECT * FROM vw_freelancer_summary WHERE freelancer_id = ?");
$sumStmt->execute([$freelancerId]);
$summary = $sumStmt->fetch() ?: [
    'total_proposals' => 0, 'active_assignments' => 0,
    'completed_assignments' => 0, 'total_earnings' => 0,
    'avg_rating' => 0, 'skill_count' => 0, 'service_count' => 0,
];

// Active assignments
$assignStmt = $pdo->prepare("
    SELECT a.assignment_id, a.assignment_status, a.progress_percent, a.milestone_notes, a.assigned_date,
           pr.project_id, pr.project_title, pr.deadline, c.organisation_name, prop.proposed_amount
      FROM Assignment a
      JOIN Proposal prop ON a.proposal_id = prop.proposal_id
      JOIN Project pr ON a.project_id = pr.project_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE prop.freelancer_id = ?
       AND a.assignment_status IN ('ASSIGNED','IN_PROGRESS','SUBMITTED')
     ORDER BY a.assigned_date DESC
");
$assignStmt->execute([$freelancerId]);
$activeAssignments = $assignStmt->fetchAll();

// Recommended open projects
$openProjects = $pdo->query("
    SELECT pr.project_id, pr.project_title, pr.budget, pr.deadline, s.service_category, c.organisation_name
      FROM Project pr
      JOIN Service s ON pr.service_id = s.service_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE pr.project_status = 'OPEN'
     ORDER BY pr.created_at DESC
     LIMIT 5
")->fetchAll();

// Recent client reviews
$revStmt = $pdo->prepare("
    SELECT r.rating, r.comment, r.created_at, pr.project_title, c.organisation_name
      FROM Review r
      JOIN Project pr ON r.project_id = pr.project_id
      JOIN Client c ON r.client_id = c.client_id
     WHERE r.freelancer_id = ? AND r.reviewer_type = 'CLIENT'
     ORDER BY r.created_at DESC
     LIMIT 4
");
$revStmt->execute([$freelancerId]);
$reviews = $revStmt->fetchAll();

$pageTitle = 'Freelancer Dashboard';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Welcome, <?= e(current_user()['name']) ?></h1>
                <p>Manage your AI expertise, proposals, active assignments, and earnings.</p>
            </div>
            <div style="display:flex; gap:0.65rem;">
                <a href="<?= e(base_url('freelancer/projects.php')) ?>" class="btn btn-primary"><?= icon('search', 16) ?> Browse Open Projects</a>
                <a href="<?= e(base_url('freelancer/profile.php')) ?>" class="btn btn-outline">Manage Skills &amp; Services</a>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Total Proposals</div>
                    <div class="kpi-num"><?= (int) $summary['total_proposals'] ?></div>
                </div>
                <div class="icon-chip"><?= icon('file', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Active Assignments</div>
                    <div class="kpi-num"><?= (int) $summary['active_assignments'] ?></div>
                </div>
                <div class="icon-chip icon-chip-purple"><?= icon('briefcase', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Verified Earnings</div>
                    <div class="kpi-num"><?= e(format_currency($summary['total_earnings'])) ?></div>
                </div>
                <div class="icon-chip"><?= icon('dollar', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Client Rating</div>
                    <div class="kpi-num"><?= number_format((float) $summary['avg_rating'], 1) ?> / 5</div>
                </div>
                <div class="icon-chip icon-chip-purple"><?= icon('star', 20) ?></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Active AI Assignments</h2>
                    <a href="<?= e(base_url('freelancer/proposals.php')) ?>" class="text-small">Update Progress</a>
                </div>
                <?php if (empty($activeAssignments)): ?>
                    <p class="text-muted text-small">You have no active assignments yet. Submit proposals on open AI projects to get started.</p>
                <?php else: ?>
                    <?php foreach ($activeAssignments as $as): ?>
                        <div style="padding:0.75rem 0; border-bottom:1px solid #f1f5f9;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                                <strong><?= e($as['project_title']) ?></strong>
                                <?= status_badge($as['assignment_status']) ?>
                            </div>
                            <div class="text-muted text-small mb-1">
                                <?= e($as['organisation_name']) ?> &middot; Agreed: <?= e(format_currency($as['proposed_amount'])) ?> &middot; Due <?= e(format_date($as['deadline'])) ?>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= (int) $as['progress_percent'] ?>%;"></div>
                            </div>
                            <div class="text-small text-muted mt-1"><?= (int) $as['progress_percent'] ?>% complete<?= $as['milestone_notes'] ? ' — ' . e($as['milestone_notes']) : '' ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Latest Open AI Projects</h2>
                    <a href="<?= e(base_url('freelancer/projects.php')) ?>" class="text-small">View All</a>
                </div>
                <?php if (empty($openProjects)): ?>
                    <p class="text-muted text-small">No open projects available right now.</p>
                <?php else: ?>
                    <?php foreach ($openProjects as $op): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; padding:0.7rem 0; border-bottom:1px solid #f1f5f9;">
                            <div>
                                <strong style="font-size:0.92rem;"><?= e($op['project_title']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;"><?= e($op['organisation_name']) ?> &middot; <?= e($op['service_category']) ?></div>
                            </div>
                            <div style="text-align:right;">
                                <strong style="color:var(--indigo-600);"><?= e(format_currency($op['budget'])) ?></strong>
                                <div><a href="<?= e(base_url('freelancer/projects.php?project_id=' . (int) $op['project_id'])) ?>" class="text-small">Propose &rarr;</a></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h2 class="card-title">Recent Client Reviews</h2>
                <span class="text-small text-muted"><?= (int) $summary['skill_count'] ?> Skills &middot; <?= (int) $summary['service_count'] ?> Services Listed</span>
            </div>
            <?php if (empty($reviews)): ?>
                <p class="text-muted text-small" style="margin:0;">Reviews from clients will appear here once assigned projects are completed.</p>
            <?php else: ?>
                <div class="grid-2">
                    <?php foreach ($reviews as $rev): ?>
                        <div style="padding:0.85rem; background:var(--surface-bg); border-radius:10px; border:1px solid var(--border);">
                            <div style="color:#f59e0b;"><?= str_repeat('&#9733;', (int) $rev['rating']) ?></div>
                            <p class="text-small mt-1 mb-1">&ldquo;<?= e($rev['comment']) ?>&rdquo;</p>
                            <div class="text-muted" style="font-size:0.8rem;"><?= e($rev['organisation_name']) ?> &middot; <?= e($rev['project_title']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
