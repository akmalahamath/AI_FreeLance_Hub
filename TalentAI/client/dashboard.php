<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Client Dashboard – TalentAI';
$pageHeading    = 'Client Organisation Workspace';
$pageSubheading = 'Publish AI projects, evaluate freelancer proposals, manage assignments, and track payments.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$statsStmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM Project WHERE client_id = ?) AS total_projects,
        (SELECT COUNT(*) FROM Project WHERE client_id = ? AND project_status = 'Open') AS open_projects,
        (SELECT COUNT(*) FROM Proposal pr INNER JOIN Project p ON pr.project_id = p.project_id WHERE p.client_id = ? AND pr.proposal_status = 'Pending') AS pending_proposals,
        (SELECT COUNT(*) FROM Assignment a INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id INNER JOIN Project p ON pr.project_id = p.project_id WHERE p.client_id = ? AND a.assignment_status IN ('Active','In Review')) AS active_assignments,
        (SELECT COALESCE(SUM(pay.amount), 0) FROM Payment pay INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id INNER JOIN Project p ON pr.project_id = p.project_id WHERE p.client_id = ? AND pay.payment_status = 'Completed') AS total_paid
");
$statsStmt->execute([$clientId, $clientId, $clientId, $clientId, $clientId]);
$stats = $statsStmt->fetch();

$projectsStmt = $pdo->prepare("
    SELECT * FROM vw_client_project_summary
    WHERE client_id = ?
    ORDER BY project_id DESC
    LIMIT 6
");
$projectsStmt->execute([$clientId]);
$recentProjects = $projectsStmt->fetchAll();

$proposalsStmt = $pdo->prepare("
    SELECT * FROM vw_freelancer_proposal_summary
    WHERE client_id = ? AND proposal_status = 'Pending'
    ORDER BY proposal_id DESC
    LIMIT 5
");
$proposalsStmt->execute([$clientId]);
$pendingProposals = $proposalsStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">My AI Projects</div>
        <div class="kpi-value"><?= (int)$stats['total_projects'] ?></div>
        <div class="kpi-sub"><?= (int)$stats['open_projects'] ?> currently open</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pending Proposals</div>
        <div class="kpi-value"><?= (int)$stats['pending_proposals'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('client/proposals.php')) ?>">Review bids &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Assignments</div>
        <div class="kpi-value"><?= (int)$stats['active_assignments'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('client/manage-assignments.php')) ?>">Manage delivery &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Confirmed Payments</div>
        <div class="kpi-value"><?= e(format_money($stats['total_paid'])) ?></div>
        <div class="kpi-sub"><a href="<?= e(url('client/payments.php')) ?>">Payment records &rarr;</a></div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Quick Actions</h2>
    </div>
    <div class="table-actions">
        <a href="<?= e(url('client/post-project.php')) ?>" class="btn btn-primary btn-sm">+ Post New AI Project</a>
        <a href="<?= e(url('client/proposals.php')) ?>" class="btn btn-outline-dark btn-sm">Review Incoming Proposals</a>
        <a href="<?= e(url('client/manage-assignments.php')) ?>" class="btn btn-outline-dark btn-sm">Manage Assignments</a>
        <a href="<?= e(url('client/payments.php')) ?>" class="btn btn-outline-dark btn-sm">Record / Confirm Payments</a>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Your Projects</h2>
            <a href="<?= e(url('client/my-projects.php')) ?>" class="btn btn-outline-dark btn-sm">View All</a>
        </div>
        <?php if (empty($recentProjects)): ?>
            <div class="empty-state">No projects posted yet. <a href="<?= e(url('client/post-project.php')) ?>">Create your first AI project</a>.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Project</th><th>Proposals</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentProjects as $proj): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('client/project-details.php?id=' . (int)$proj['project_id'])) ?>">
                                        <strong><?= e($proj['project_title']) ?></strong>
                                    </a>
                                    <div class="text-muted" style="font-size:0.8rem;"><?= e($proj['service_name']) ?> &middot; <?= e(format_money($proj['budget'])) ?></div>
                                </td>
                                <td><?= (int)$proj['proposal_count'] ?></td>
                                <td><span class="badge <?= e(status_badge_class($proj['project_status'])) ?>"><?= e($proj['project_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Proposals Awaiting Review</h2>
            <a href="<?= e(url('client/proposals.php')) ?>" class="btn btn-outline-dark btn-sm">Open Inbox</a>
        </div>
        <?php if (empty($pendingProposals)): ?>
            <div class="empty-state">No pending proposals awaiting action.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Freelancer</th><th>Project</th><th>Bid</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($pendingProposals as $pp): ?>
                            <tr>
                                <td><strong><?= e($pp['freelancer_name']) ?></strong></td>
                                <td><?= e($pp['project_title']) ?></td>
                                <td><?= e(format_money($pp['proposed_amount'])) ?></td>
                                <td><a href="<?= e(url('client/project-details.php?id=' . (int)$pp['project_id'])) ?>" class="btn btn-primary btn-sm">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
