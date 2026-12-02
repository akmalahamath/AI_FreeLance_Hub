<?php
/**
 * NexAI Client Proposal Review & Acceptance (uses Stored Procedure sp_get_project_proposals)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

$selectedProjectId = (int) ($_GET['project_id'] ?? 0);

// Client's projects for selector
$myProjectsStmt = $pdo->prepare("
    SELECT project_id, project_title, project_status, budget,
           fn_project_proposal_count(project_id) AS proposal_count
      FROM Project
     WHERE client_id = ?
     ORDER BY created_at DESC
");
$myProjectsStmt->execute([$clientId]);
$myProjects = $myProjectsStmt->fetchAll();

if ($selectedProjectId <= 0 && !empty($myProjects)) {
    $selectedProjectId = (int) $myProjects[0]['project_id'];
}

$selectedProject = null;
$proposals = [];

if ($selectedProjectId > 0) {
    foreach ($myProjects as $mp) {
        if ((int) $mp['project_id'] === $selectedProjectId) {
            $selectedProject = $mp;
            break;
        }
    }
    if ($selectedProject) {
        // Call Stored Procedure sp_get_project_proposals
        $call = $pdo->prepare("CALL sp_get_project_proposals(?)");
        $call->execute([$selectedProjectId]);
        $proposals = $call->fetchAll();
        $call->closeCursor();
    }
}

$pageTitle = 'Review Proposals';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Review Freelancer Proposals</h1>
                <p>Compare specialist proposals, hourly rates, ratings, and accept the best fit for your AI project.</p>
            </div>
        </div>

        <?php if (empty($myProjects)): ?>
            <div class="card text-center">
                <h3>No projects available</h3>
                <p class="text-muted">Post an AI project first to receive freelancer proposals.</p>
                <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary">Post Project</a>
            </div>
        <?php else: ?>
            <form method="GET" action="<?= e(base_url('client/proposals.php')) ?>" class="filter-bar">
                <div class="form-group">
                    <label class="form-label" for="project_id">Select Project</label>
                    <select id="project_id" name="project_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($myProjects as $mp): ?>
                            <option value="<?= (int) $mp['project_id'] ?>" <?= $selectedProjectId === (int) $mp['project_id'] ? 'selected' : '' ?>>
                                <?= e($mp['project_title']) ?> (<?= (int) $mp['proposal_count'] ?> proposals · <?= e($mp['project_status']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-outline">Load Proposals</button>
            </form>

            <?php if ($selectedProject): ?>
                <div class="card mb-2" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.75rem;">
                    <div>
                        <strong><?= e($selectedProject['project_title']) ?></strong>
                        <span class="text-muted text-small"> &middot; Target Budget: <?= e(format_currency($selectedProject['budget'])) ?></span>
                    </div>
                    <?= status_badge($selectedProject['project_status']) ?>
                </div>

                <?php if (empty($proposals)): ?>
                    <div class="card text-center">
                        <p class="text-muted" style="margin:0;">No proposals have been submitted for this project yet.</p>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:1rem;">
                        <?php foreach ($proposals as $prop): ?>
                            <article class="card">
                                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:0.75rem;">
                                    <div style="display:flex; align-items:center; gap:0.75rem;">
                                        <div class="avatar-circle"><?= e(strtoupper(substr($prop['full_name'], 0, 1))) ?></div>
                                        <div>
                                            <h3 class="card-title"><?= e($prop['full_name']) ?></h3>
                                            <div class="text-muted text-small">
                                                <?= e($prop['professional_title']) ?> &middot; <?= e($prop['country']) ?>
                                                &middot; &#9733; <?= number_format((float) $prop['avg_rating'], 1) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div style="text-align:right;">
                                        <div style="font-size:1.15rem; font-weight:800; color:var(--indigo-600);"><?= e(format_currency($prop['proposed_amount'])) ?></div>
                                        <div class="text-muted text-small"><?= (int) $prop['estimated_days'] ?> days delivery</div>
                                    </div>
                                </div>

                                <p class="text-small"><?= nl2br(e($prop['proposal_description'])) ?></p>

                                <?php if (!empty($prop['skills_list'])): ?>
                                    <div class="text-small text-muted mb-2"><strong>Verified Skills:</strong> <?= e($prop['skills_list']) ?></div>
                                <?php endif; ?>

                                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.75rem; padding-top:0.75rem; border-top:1px solid #f1f5f9;">
                                    <div>
                                        <?= status_badge($prop['proposal_status']) ?>
                                        <span class="text-muted text-small"> &middot; Submitted <?= e(format_date($prop['submitted_at'])) ?></span>
                                    </div>
                                    <?php if ($prop['proposal_status'] === 'PENDING' && $selectedProject['project_status'] === 'OPEN'): ?>
                                        <div style="display:flex; gap:0.5rem;">
                                            <form action="<?= e(base_url('actions/proposal_action.php')) ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="accept_proposal">
                                                <input type="hidden" name="proposal_id" value="<?= (int) $prop['proposal_id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm" data-confirm="Accept this proposal and assign the freelancer? Other pending proposals will be rejected.">Accept &amp; Assign</button>
                                            </form>
                                            <form action="<?= e(base_url('actions/proposal_action.php')) ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="reject_proposal">
                                                <input type="hidden" name="proposal_id" value="<?= (int) $prop['proposal_id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Reject this proposal?">Reject</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
