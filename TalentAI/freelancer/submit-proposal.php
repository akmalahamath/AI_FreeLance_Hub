<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId = current_user_id();
$projectId    = (int)($_GET['project_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, c.organisation_name, s.service_name
    FROM Project p
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Service s ON p.service_id = s.service_id
    WHERE p.project_id = ?
");
$stmt->execute([$projectId]);
$project = $stmt->fetch();

if (!$project || $project['project_status'] !== 'Open') {
    set_flash('error', 'Proposals can only be submitted to Open projects.');
    redirect('freelancer/browse-projects.php');
}

$dupStmt = $pdo->prepare("SELECT proposal_id FROM Proposal WHERE project_id = ? AND freelancer_id = ?");
$dupStmt->execute([$projectId, $freelancerId]);
if ($dupStmt->fetch()) {
    set_flash('warning', 'You have already submitted a proposal for this project.');
    redirect('freelancer/my-proposals.php');
}

$pageTitle      = 'Submit Proposal – TalentAI';
$pageHeading    = 'Submit Proposal';
$pageSubheading = 'Propose your architecture, delivery timeline, and pricing for this AI project.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

require __DIR__ . '/../includes/header.php';
?>

<div class="panel" style="max-width:780px;">
    <div class="panel-header">
        <div>
            <h2 class="panel-title"><?= e($project['project_title']) ?></h2>
            <p class="text-muted" style="font-size:0.88rem;">
                <?= e($project['organisation_name']) ?> &middot; <?= e($project['service_name']) ?> &middot;
                Client Budget: <strong><?= e(format_money($project['budget'])) ?></strong>
            </p>
        </div>
        <span class="badge badge-info">Open</span>
    </div>

    <form method="POST" action="<?= e(url('actions/proposal_action.php')) ?>" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_proposal">
        <input type="hidden" name="project_id" value="<?= (int)$projectId ?>">

        <div class="form-group">
            <label class="form-label" for="proposedAmount">Proposed Amount (USD) <span class="required">*</span></label>
            <input type="number" id="proposedAmount" name="proposed_amount" class="form-control" data-label="Proposed Amount" step="0.01" min="1" value="<?= e((string)$project['budget']) ?>" required>
            <div class="field-error"></div>
        </div>

        <div class="form-group">
            <label class="form-label" for="proposalDescription">Technical Approach &amp; Deliverables <span class="required">*</span></label>
            <textarea id="proposalDescription" name="proposal_description" class="form-control" data-label="Proposal Description" minlength="15" rows="6" placeholder="Describe your model architecture, evaluation metrics, deployment stack, and milestone breakdown..." required></textarea>
            <div class="field-error"></div>
        </div>

        <div class="table-actions">
            <button type="submit" class="btn btn-primary">Submit Proposal</button>
            <a href="<?= e(url('freelancer/project-details.php?id=' . $projectId)) ?>" class="btn btn-outline-dark">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
