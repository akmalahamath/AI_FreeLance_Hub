<?php
/**
 * NexAI Client Dashboard
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

// Metrics from vw_client_project_summary
$projStmt = $pdo->prepare("SELECT * FROM vw_client_project_summary WHERE client_id = ? ORDER BY created_at DESC");
$projStmt->execute([$clientId]);
$myProjects = $projStmt->fetchAll();

$totalProjects = count($myProjects);
$openCount = 0;
$activeAssignCount = 0;
$totalSpent = 0.0;
foreach ($myProjects as $mp) {
    if ($mp['project_status'] === 'OPEN') $openCount++;
    if (in_array($mp['assignment_status'], ['ASSIGNED', 'IN_PROGRESS', 'SUBMITTED'], true)) $activeAssignCount++;
    $totalSpent += (float) $mp['total_paid'];
}

$pendingPropsStmt = $pdo->prepare("
    SELECT COUNT(*)
      FROM Proposal p
      JOIN Project pr ON p.project_id = pr.project_id
     WHERE pr.client_id = ? AND p.proposal_status = 'PENDING'
");
$pendingPropsStmt->execute([$clientId]);
$pendingProposalsCount = (int) $pendingPropsStmt->fetchColumn();

$recentProposalsStmt = $pdo->prepare("
    SELECT p.proposal_id, p.proposed_amount, p.estimated_days, p.submitted_at,
           pr.project_id, pr.project_title,
           f.full_name, f.country, fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating
      FROM Proposal p
      JOIN Project pr ON p.project_id = pr.project_id
      JOIN Freelancer f ON p.freelancer_id = f.freelancer_id
     WHERE pr.client_id = ? AND p.proposal_status = 'PENDING'
     ORDER BY p.submitted_at DESC
     LIMIT 5
");
$recentProposalsStmt->execute([$clientId]);
$recentProposals = $recentProposalsStmt->fetchAll();

$pageTitle = 'Client Dashboard';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1><?= e(current_user()['name']) ?></h1>
                <p>Manage your AI initiatives, review specialist proposals, and track project milestones.</p>
            </div>
            <div style="display:flex; gap:0.65rem;">
                <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary"><?= icon('plus', 16) ?> Post New AI Project</a>
                <a href="<?= e(base_url('talent.php')) ?>" class="btn btn-outline">Browse AI Talent</a>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Posted Projects</div>
                    <div class="kpi-num"><?= $totalProjects ?></div>
                </div>
                <div class="icon-chip"><?= icon('briefcase', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Pending Proposals</div>
                    <div class="kpi-num"><?= $pendingProposalsCount ?></div>
                </div>
                <div class="icon-chip icon-chip-purple"><?= icon('file', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Active Assignments</div>
                    <div class="kpi-num"><?= $activeAssignCount ?></div>
                </div>
                <div class="icon-chip"><?= icon('cpu', 20) ?></div>
            </div>
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Total Completed Pay</div>
                    <div class="kpi-num"><?= e(format_currency($totalSpent)) ?></div>
                </div>
                <div class="icon-chip icon-chip-purple"><?= icon('dollar', 20) ?></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My Recent AI Projects</h2>
                    <a href="<?= e(base_url('client/projects.php')) ?>" class="text-small">Manage All</a>
                </div>
                <?php if (empty($myProjects)): ?>
                    <p class="text-muted text-small">You have not posted any AI projects yet. <a href="<?= e(base_url('client/post-project.php')) ?>">Post your first project</a>.</p>
                <?php else: ?>
                    <?php foreach (array_slice($myProjects, 0, 5) as $mp): ?>
                        <div style="padding:0.75rem 0; border-bottom:1px solid #f1f5f9;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                                <strong><?= e($mp['project_title']) ?></strong>
                                <?= status_badge($mp['project_status']) ?>
                            </div>
                            <div class="text-muted text-small mt-1">
                                Budget: <?= e(format_currency($mp['budget'])) ?> &middot; <?= (int) $mp['proposal_count'] ?> proposals
                                <?php if ($mp['assigned_freelancer_name']): ?>
                                    &middot; Assigned: <strong><?= e($mp['assigned_freelancer_name']) ?></strong> (<?= (int) $mp['progress_percent'] ?>%)
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Proposals Awaiting Review</h2>
                    <a href="<?= e(base_url('client/proposals.php')) ?>" class="text-small">Review Queue</a>
                </div>
                <?php if (empty($recentProposals)): ?>
                    <p class="text-muted text-small">No pending proposals awaiting decision.</p>
                <?php else: ?>
                    <?php foreach ($recentProposals as $rp): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; padding:0.7rem 0; border-bottom:1px solid #f1f5f9;">
                            <div>
                                <strong><?= e($rp['full_name']) ?></strong> <span class="text-small text-muted">(&#9733; <?= number_format((float) $rp['avg_rating'], 1) ?>)</span>
                                <div class="text-muted text-small">For: <?= e($rp['project_title']) ?></div>
                            </div>
                            <div style="text-align:right;">
                                <strong><?= e(format_currency($rp['proposed_amount'])) ?></strong>
                                <div><a href="<?= e(base_url('client/proposals.php?project_id=' . (int) $rp['project_id'])) ?>" class="text-small">Inspect &rarr;</a></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
