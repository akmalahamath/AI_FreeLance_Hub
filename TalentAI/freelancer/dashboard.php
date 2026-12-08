<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'Freelancer Dashboard – TalentAI';
$pageHeading    = 'Freelancer Workspace';
$pageSubheading = 'Manage your AI skills, proposals, active assignments, and milestone earnings.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$profileStmt = $pdo->prepare("SELECT * FROM Freelancer WHERE freelancer_id = ?");
$profileStmt->execute([$freelancerId]);
$freelancer = $profileStmt->fetch();

$statsStmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM FreelancerSkill WHERE freelancer_id = ?) AS skill_count,
        (SELECT COUNT(*) FROM FreelancerService WHERE freelancer_id = ?) AS service_count,
        (SELECT COUNT(*) FROM Proposal WHERE freelancer_id = ?) AS proposal_count,
        (SELECT COUNT(*) FROM Assignment a INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id WHERE pr.freelancer_id = ? AND a.assignment_status IN ('Active','In Review')) AS active_assignments,
        (SELECT COALESCE(SUM(pay.amount), 0) FROM Payment pay INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id WHERE pr.freelancer_id = ? AND pay.payment_status = 'Completed') AS total_earned,
        fn_freelancer_avg_rating(?) AS avg_rating
");
$statsStmt->execute([$freelancerId, $freelancerId, $freelancerId, $freelancerId, $freelancerId, $freelancerId]);
$stats = $statsStmt->fetch();

$recentProposalsStmt = $pdo->prepare("
    SELECT * FROM vw_freelancer_proposal_summary
    WHERE freelancer_id = ?
    ORDER BY proposal_id DESC
    LIMIT 5
");
$recentProposalsStmt->execute([$freelancerId]);
$recentProposals = $recentProposalsStmt->fetchAll();

$openProjects = $pdo->query("
    SELECT p.project_id, p.project_title, p.budget, p.deadline, s.service_name, c.organisation_name
    FROM Project p
    INNER JOIN Service s ON p.service_id = s.service_id
    INNER JOIN Client c ON p.client_id = c.client_id
    WHERE p.project_status = 'Open'
    ORDER BY p.project_id DESC
    LIMIT 4
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Proposals Submitted</div>
        <div class="kpi-value"><?= (int)$stats['proposal_count'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('freelancer/my-proposals.php')) ?>">View proposals &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Assignments</div>
        <div class="kpi-value"><?= (int)$stats['active_assignments'] ?></div>
        <div class="kpi-sub"><a href="<?= e(url('freelancer/my-assignments.php')) ?>">Track delivery &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Completed Earnings</div>
        <div class="kpi-value"><?= e(format_money($stats['total_earned'])) ?></div>
        <div class="kpi-sub"><a href="<?= e(url('freelancer/payments.php')) ?>">Payment history &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Client Rating</div>
        <div class="kpi-value"><?= $stats['avg_rating'] > 0 ? number_format((float)$stats['avg_rating'], 1) . ' / 5' : 'New' ?></div>
        <div class="kpi-sub"><?= (int)$stats['skill_count'] ?> skills &middot; <?= (int)$stats['service_count'] ?> services</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Quick Actions</h2>
    </div>
    <div class="table-actions">
        <a href="<?= e(url('freelancer/browse-projects.php')) ?>" class="btn btn-primary btn-sm">Browse Open Projects</a>
        <a href="<?= e(url('freelancer/my-skills.php')) ?>" class="btn btn-outline-dark btn-sm">Manage AI Skills</a>
        <a href="<?= e(url('freelancer/my-services.php')) ?>" class="btn btn-outline-dark btn-sm">Select AI Services</a>
        <a href="<?= e(url('freelancer/edit-profile.php')) ?>" class="btn btn-outline-dark btn-sm">Update Hourly Rate &amp; Photo</a>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Recent Proposals</h2>
            <a href="<?= e(url('freelancer/my-proposals.php')) ?>" class="btn btn-outline-dark btn-sm">All Proposals</a>
        </div>
        <?php if (empty($recentProposals)): ?>
            <div class="empty-state">You haven't submitted any proposals yet. <a href="<?= e(url('freelancer/browse-projects.php')) ?>">Browse open projects</a>.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Bid</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentProposals as $prop): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$prop['project_id'])) ?>">
                                        <strong><?= e($prop['project_title']) ?></strong>
                                    </a>
                                    <div class="text-muted" style="font-size:0.8rem;"><?= e($prop['organisation_name']) ?></div>
                                </td>
                                <td><?= e(format_money($prop['proposed_amount'])) ?></td>
                                <td><span class="badge <?= e(status_badge_class($prop['proposal_status'])) ?>"><?= e($prop['proposal_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Latest Open AI Projects</h2>
            <a href="<?= e(url('freelancer/browse-projects.php')) ?>" class="btn btn-outline-dark btn-sm">Browse All</a>
        </div>
        <?php if (empty($openProjects)): ?>
            <div class="empty-state">No open projects right now. Check back soon!</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Budget</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($openProjects as $op): ?>
                            <tr>
                                <td>
                                    <strong><?= e($op['project_title']) ?></strong>
                                    <div class="text-muted" style="font-size:0.8rem;"><?= e($op['service_name']) ?> &middot; <?= e($op['organisation_name']) ?></div>
                                </td>
                                <td><?= e(format_money($op['budget'])) ?></td>
                                <td><a href="<?= e(url('freelancer/project-details.php?id=' . (int)$op['project_id'])) ?>" class="btn btn-primary btn-sm">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
