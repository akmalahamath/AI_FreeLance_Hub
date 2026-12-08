<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId = current_user_id();
$projectId    = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, c.organisation_name, c.contact_name, c.country AS client_country,
           s.service_name, s.service_category, s.description AS service_description,
           fn_project_proposal_count(p.project_id) AS proposal_count
    FROM Project p
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Service s ON p.service_id = s.service_id
    WHERE p.project_id = ?
");
$stmt->execute([$projectId]);
$project = $stmt->fetch();

if (!$project) {
    set_flash('error', 'Project not found.');
    redirect('freelancer/browse-projects.php');
}

$skillsStmt = $pdo->prepare("
    SELECT sk.skill_name, sk.skill_category
    FROM ProjectSkill ps
    INNER JOIN Skill sk ON ps.skill_id = sk.skill_id
    WHERE ps.project_id = ?
");
$skillsStmt->execute([$projectId]);
$reqSkills = $skillsStmt->fetchAll();

$myPropStmt = $pdo->prepare("SELECT * FROM Proposal WHERE project_id = ? AND freelancer_id = ?");
$myPropStmt->execute([$projectId, $freelancerId]);
$myProposal = $myPropStmt->fetch();

$myAssignStmt = $pdo->prepare("
    SELECT a.assignment_id
    FROM Assignment a
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    WHERE pr.project_id = ? AND pr.freelancer_id = ? AND a.assignment_status <> 'Cancelled'
    LIMIT 1
");
$myAssignStmt->execute([$projectId, $freelancerId]);
$hasActiveAssignment = (bool)$myAssignStmt->fetchColumn();

$reviewsStmt = $pdo->prepare("
    SELECT * FROM vw_review_details
    WHERE project_id = ?
    ORDER BY review_id DESC
");
$reviewsStmt->execute([$projectId]);
$projectReviews = $reviewsStmt->fetchAll();

$projDisputesStmt = $pdo->prepare("
    SELECT * FROM vw_dispute_details
    WHERE project_id = ? AND freelancer_id = ?
    ORDER BY dispute_id DESC
");
$projDisputesStmt->execute([$projectId, $freelancerId]);
$projectDisputes = $projDisputesStmt->fetchAll();

$projectFiles = get_project_files($projectId);

$pageTitle      = $project['project_title'] . ' – TalentAI';
$pageHeading    = $project['project_title'];
$pageSubheading = $project['service_name'] . ' · ' . $project['organisation_name'];
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div class="table-actions">
            <span class="badge <?= e(status_badge_class($project['project_status'])) ?>"><?= e($project['project_status']) ?></span>
            <span class="badge badge-purple"><?= e($project['service_category']) ?></span>
        </div>
        <div class="table-actions">
            <a href="<?= e(url('freelancer/browse-projects.php')) ?>" class="btn btn-outline-dark btn-sm">&larr; Back to Projects</a>
            <?php if (!$myProposal && $project['project_status'] === 'Open'): ?>
                <a href="<?= e(url('freelancer/submit-proposal.php?project_id=' . $projectId)) ?>" class="btn btn-primary btn-sm">Submit Proposal</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Project Budget</div>
            <div class="kpi-value"><?= e(format_money($project['budget'])) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Target Deadline</div>
            <div class="kpi-value" style="font-size:1.35rem;"><?= e(format_date($project['deadline'])) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Proposals</div>
            <div class="kpi-value"><?= (int)$project['proposal_count'] ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Client Location</div>
            <div class="kpi-value" style="font-size:1.35rem;"><?= e($project['client_country']) ?></div>
        </div>
    </div>

    <h3 class="panel-title mb-2">Project Scope &amp; Description</h3>
    <p class="mb-3" style="white-space:pre-line;"><?= e($project['description']) ?></p>

    <h3 class="panel-title mb-2">Required AI Skills</h3>
    <div class="tag-list mb-3">
        <?php foreach ($reqSkills as $sk): ?>
            <span class="tag"><?= e($sk['skill_name']) ?> (<?= e($sk['skill_category']) ?>)</span>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($projectFiles)): ?>
        <h3 class="panel-title mb-2">Project Brief Attachments</h3>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:6px;">
            <?php foreach ($projectFiles as $file): ?>
                <li><a href="<?= e($file['url']) ?>" target="_blank" rel="noopener"><?= e($file['name']) ?></a> (<?= number_format($file['size'] / 1024, 1) ?> KB)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php if ($myProposal): ?>
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Your Submitted Proposal</h2>
            <span class="badge <?= e(status_badge_class($myProposal['proposal_status'])) ?>"><?= e($myProposal['proposal_status']) ?></span>
        </div>
        <p><strong>Proposed Amount:</strong> <?= e(format_money($myProposal['proposed_amount'])) ?></p>
        <p class="mt-1"><?= e($myProposal['proposal_description']) ?></p>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Project Reviews</h2>
    </div>
    <?php if (empty($projectReviews)): ?>
        <div class="empty-state">No reviews have been posted for this project yet.</div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($projectReviews as $rev): ?>
                <div class="card">
                    <div class="card-header-row">
                        <span class="badge badge-info">By <?= e($rev['reviewer_type']) ?></span>
                        <?= render_stars($rev['rating']) ?>
                    </div>
                    <p class="card-text"><?= e($rev['comment']) ?></p>
                    <div class="card-meta">
                        <span>Client: <?= e($rev['organisation_name']) ?></span>
                        <span>Freelancer: <?= e($rev['freelancer_name']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($hasActiveAssignment): ?>
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Raise a dispute</h2>
        </div>
        <form method="POST" action="<?= e(url('actions/dispute_action.php')) ?>" data-validate="true">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="project_id" value="<?= (int)$projectId ?>">
            <div class="form-group">
                <label class="form-label" for="disputeSubject">Subject <span class="required">*</span></label>
                <input type="text" id="disputeSubject" name="subject" class="form-control" maxlength="150" minlength="3" required placeholder="Brief summary of the issue">
            </div>
            <div class="form-group">
                <label class="form-label" for="disputeDescription">Description <span class="required">*</span></label>
                <textarea id="disputeDescription" name="description" class="form-control" rows="3" minlength="5" required placeholder="Describe the issue clearly for platform administration"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Submit Dispute</button>
        </form>

        <?php if (!empty($projectDisputes)): ?>
            <hr style="margin:20px 0;border:none;border-top:1px solid var(--slate-200);">
            <h3 class="panel-title mb-2">Your Disputes on This Project (<?= count($projectDisputes) ?>)</h3>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($projectDisputes as $pd): ?>
                    <div style="padding:12px;border:1px solid var(--slate-200);border-radius:8px;">
                        <div class="flex-between mb-1">
                            <strong>#<?= (int)$pd['dispute_id'] ?> · <?= e($pd['subject']) ?></strong>
                            <span class="badge <?= e(status_badge_class($pd['dispute_status'])) ?>"><?= e($pd['dispute_status']) ?></span>
                        </div>
                        <p style="font-size:0.88rem;margin-bottom:4px;"><?= e($pd['description']) ?></p>
                        <div class="text-muted" style="font-size:0.8rem;">
                            Raised by <?= e($pd['raised_by']) ?>
                            &middot; Handler: <?= $pd['admin_name'] ? e($pd['admin_name']) : 'Pending Assignment' ?>
                            &middot; <?= e(format_date($pd['created_at'])) ?>
                        </div>
                        <?php if (!empty($pd['resolution_note'])): ?>
                            <div style="margin-top:6px;padding:8px;background:var(--slate-50);border-radius:6px;font-size:0.85rem;">
                                <strong>Resolution Note:</strong> <?= e($pd['resolution_note']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
