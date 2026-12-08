<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId  = current_user_id();
$projectId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM Project WHERE project_id = ? AND client_id = ?");
$stmt->execute([$projectId, $clientId]);
$project = $stmt->fetch();

if (!$project) {
    set_flash('error', 'Project not found or you do not have permission to manage it.');
    redirect('client/my-projects.php');
}

$services = $pdo->query("SELECT service_id, service_name, service_category FROM Service ORDER BY service_category, service_name")->fetchAll();
$skills   = $pdo->query("SELECT skill_id, skill_name, skill_category FROM Skill ORDER BY skill_category, skill_name")->fetchAll();

$curSkStmt = $pdo->prepare("SELECT skill_id FROM ProjectSkill WHERE project_id = ?");
$curSkStmt->execute([$projectId]);
$currentSkillIds = array_map('intval', $curSkStmt->fetchAll(PDO::FETCH_COLUMN));

// Retrieve proposals using stored procedure sp_get_project_proposals
$propStmt = $pdo->prepare("CALL sp_get_project_proposals(?)");
$propStmt->execute([$projectId]);
$proposals = $propStmt->fetchAll();
$propStmt->closeCursor();

// Retrieve recommended freelancers using stored procedure sp_find_freelancers_by_project_skills
$recStmt = $pdo->prepare("CALL sp_find_freelancers_by_project_skills(?)");
$recStmt->execute([$projectId]);
$recommendedFreelancers = $recStmt->fetchAll();
$recStmt->closeCursor();

// Check for non-cancelled assignment for dispute form
$disputeAssignStmt = $pdo->prepare("
    SELECT pr.freelancer_id, f.full_name AS freelancer_name
    FROM Assignment a
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    WHERE pr.project_id = ? AND a.assignment_status <> 'Cancelled'
    LIMIT 1
");
$disputeAssignStmt->execute([$projectId]);
$disputeAssigned = $disputeAssignStmt->fetch();

// Fetch existing disputes for this project
$projDisputesStmt = $pdo->prepare("
    SELECT * FROM vw_dispute_details
    WHERE project_id = ? AND client_id = ?
    ORDER BY dispute_id DESC
");
$projDisputesStmt->execute([$projectId, $clientId]);
$projectDisputes = $projDisputesStmt->fetchAll();

$projectFiles = get_project_files($projectId);

$pageTitle      = 'Manage Project – ' . $project['project_title'];
$pageHeading    = $project['project_title'];
$pageSubheading = 'Edit project scope, update required AI skills, and review submitted proposals.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div class="table-actions">
            <span class="badge <?= e(status_badge_class($project['project_status'])) ?>"><?= e($project['project_status']) ?></span>
            <strong>Budget: <?= e(format_money($project['budget'])) ?></strong>
            <span class="text-muted">Deadline: <?= e(format_date($project['deadline'])) ?></span>
        </div>
        <a href="<?= e(url('client/my-projects.php')) ?>" class="btn btn-outline-dark btn-sm">&larr; My Projects</a>
    </div>

    <form method="POST" action="<?= e(url('actions/project_action.php')) ?>" enctype="multipart/form-data" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_project">
        <input type="hidden" name="project_id" value="<?= (int)$projectId ?>">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="projectTitle">Project Title <span class="required">*</span></label>
                <input type="text" id="projectTitle" name="project_title" class="form-control" data-label="Project Title" value="<?= e($project['project_title']) ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="serviceId">AI Service <span class="required">*</span></label>
                <select id="serviceId" name="service_id" class="form-control" required>
                    <?php foreach ($services as $sv): ?>
                        <option value="<?= (int)$sv['service_id'] ?>" <?= (int)$project['service_id'] === (int)$sv['service_id'] ? 'selected' : '' ?>>
                            <?= e($sv['service_category'] . ' — ' . $sv['service_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="budget">Budget (USD) <span class="required">*</span></label>
                <input type="number" id="budget" name="budget" class="form-control" step="0.01" min="1" value="<?= e((string)$project['budget']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="deadline">Deadline <span class="required">*</span></label>
                <input type="date" id="deadline" name="deadline" class="form-control" value="<?= e($project['deadline']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="projectStatus">Project Status</label>
                <select id="projectStatus" name="project_status" class="form-control">
                    <?php foreach (['Open', 'In Progress', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $project['project_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="projectFile">Add Attachment (Optional)</label>
                <input type="file" id="projectFile" name="project_file" class="form-control">
            </div>

            <div class="form-group full-width">
                <label class="form-label" for="description">Description <span class="required">*</span></label>
                <textarea id="description" name="description" class="form-control" minlength="15" rows="4" required><?= e($project['description']) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label class="form-label">Required AI Skills</label>
                <div class="chip-grid">
                    <?php foreach ($skills as $sk): ?>
                        <label class="chip-option">
                            <input type="checkbox" name="skill_ids[]" value="<?= (int)$sk['skill_id'] ?>" <?= in_array((int)$sk['skill_id'], $currentSkillIds, true) ? 'checked' : '' ?>>
                            <span><?= e($sk['skill_name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($projectFiles)): ?>
            <div class="mb-2">
                <strong>Uploaded Brief Files:</strong>
                <?php foreach ($projectFiles as $pf): ?>
                    <a href="<?= e($pf['url']) ?>" target="_blank" rel="noopener" style="margin-left:10px;"><?= e($pf['name']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary">Save Project Changes</button>
    </form>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Submitted Proposals (<?= count($proposals) ?>)</h2>
    </div>
    <?php if (empty($proposals)): ?>
        <div class="empty-state">No freelancers have submitted proposals for this project yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Freelancer</th>
                        <th>Proposed Bid</th>
                        <th>Proposal Pitch</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proposals as $pr): ?>
                        <tr>
                            <td>
                                <strong><?= e($pr['freelancer_name']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;">
                                    <?= e($pr['freelancer_country']) ?> &middot; Rate: <?= e(format_money($pr['hourly_rate'])) ?>/hr
                                    &middot; Rating: <?= $pr['avg_rating'] > 0 ? number_format((float)$pr['avg_rating'], 1) : 'New' ?>
                                </div>
                            </td>
                            <td><strong><?= e(format_money($pr['proposed_amount'])) ?></strong></td>
                            <td style="max-width:340px;"><?= e($pr['proposal_description']) ?></td>
                            <td><span class="badge <?= e(status_badge_class($pr['proposal_status'])) ?>"><?= e($pr['proposal_status']) ?></span></td>
                            <td>
                                <?php if ($pr['proposal_status'] === 'Pending'): ?>
                                    <div class="table-actions">
                                        <form method="POST" action="<?= e(url('actions/assignment_action.php')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="accept_proposal">
                                            <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm" data-confirm="Accept this proposal and create a project assignment?">Accept &amp; Assign</button>
                                        </form>
                                        <form method="POST" action="<?= e(url('actions/proposal_action.php')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject_proposal">
                                            <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Reject this proposal?">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.84rem;">Processed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Recommended freelancers (<?= count($recommendedFreelancers) ?>)</h2>
    </div>
    <?php if (empty($recommendedFreelancers)): ?>
        <div class="empty-state">No matching freelancers found for this project's required skills yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Freelancer</th>
                        <th>Country</th>
                        <th>Hourly Rate</th>
                        <th>Avg Rating</th>
                        <th>Matching Skills</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recommendedFreelancers as $rf): ?>
                        <tr>
                            <td><strong><?= e($rf['full_name']) ?></strong></td>
                            <td><?= e($rf['country']) ?></td>
                            <td><?= e(format_money($rf['hourly_rate'])) ?>/hr</td>
                            <td><?= (float)$rf['avg_rating'] > 0 ? number_format((float)$rf['avg_rating'], 1) . ' / 5' : 'New' ?></td>
                            <td><span class="badge badge-info"><?= (int)$rf['matching_skill_count'] ?> matching</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Raise a dispute</h2>
    </div>
    <?php if ($disputeAssigned || !empty($proposals)): ?>
        <form method="POST" action="<?= e(url('actions/dispute_action.php')) ?>" data-validate="true">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="project_id" value="<?= (int)$projectId ?>">
            <?php if ($disputeAssigned): ?>
                <input type="hidden" name="freelancer_id" value="<?= (int)$disputeAssigned['freelancer_id'] ?>">
                <p class="text-muted mb-2" style="font-size:0.88rem;">Assigned freelancer: <strong><?= e($disputeAssigned['freelancer_name']) ?></strong></p>
            <?php else: ?>
                <div class="form-group">
                    <label class="form-label" for="disputeFreelancer">Freelancer <span class="required">*</span></label>
                    <select id="disputeFreelancer" name="freelancer_id" class="form-control" required>
                        <?php foreach ($proposals as $pr): ?>
                            <option value="<?= (int)$pr['freelancer_id'] ?>"><?= e($pr['freelancer_name']) ?> (<?= e($pr['proposal_status']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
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
    <?php else: ?>
        <div class="empty-state">A dispute can be raised once a freelancer has submitted a proposal or been assigned to this project.</div>
    <?php endif; ?>

    <?php if (!empty($projectDisputes)): ?>
        <hr style="margin:20px 0;border:none;border-top:1px solid var(--slate-200);">
        <h3 class="panel-title mb-2">Project Disputes (<?= count($projectDisputes) ?>)</h3>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($projectDisputes as $pd): ?>
                <div style="padding:12px;border:1px solid var(--slate-200);border-radius:8px;">
                    <div class="flex-between mb-1">
                        <strong>#<?= (int)$pd['dispute_id'] ?> · <?= e($pd['subject']) ?></strong>
                        <span class="badge <?= e(status_badge_class($pd['dispute_status'])) ?>"><?= e($pd['dispute_status']) ?></span>
                    </div>
                    <p style="font-size:0.88rem;margin-bottom:4px;"><?= e($pd['description']) ?></p>
                    <div class="text-muted" style="font-size:0.8rem;">
                        Raised by <?= e($pd['raised_by']) ?> &middot; Freelancer: <?= e($pd['freelancer_name']) ?>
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

<?php require __DIR__ . '/../includes/footer.php'; ?>
