<?php
/**
 * NexAI Client Projects, Assignment Tracking & Freelancer Review Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

$stmt = $pdo->prepare("
    SELECT v.*, pr.description, pr.requirements, pr.attachment_path,
           EXISTS(SELECT 1 FROM Review r WHERE r.project_id = v.project_id AND r.reviewer_type = 'CLIENT') AS client_reviewed
      FROM vw_client_project_summary v
      JOIN Project pr ON v.project_id = pr.project_id
     WHERE v.client_id = ?
     ORDER BY v.created_at DESC
");
$stmt->execute([$clientId]);
$projects = $stmt->fetchAll();

// Map required skills
$skillsMap = [];
if (!empty($projects)) {
    $ids = array_column($projects, 'project_id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $skStmt = $pdo->prepare("
        SELECT ps.project_id, sk.skill_name
          FROM ProjectSkill ps
          JOIN Skill sk ON ps.skill_id = sk.skill_id
         WHERE ps.project_id IN ($ph)
    ");
    $skStmt->execute($ids);
    foreach ($skStmt->fetchAll() as $r) {
        $skillsMap[$r['project_id']][] = $r['skill_name'];
    }
}

$pageTitle = 'My AI Projects';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>My Posted AI Projects</h1>
                <p>Edit briefs, monitor assigned freelancer progress, mark deliveries complete, and rate completed work.</p>
            </div>
            <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary"><?= icon('plus', 16) ?> Post New Project</a>
        </div>

        <?php if (empty($projects)): ?>
            <div class="card text-center">
                <h3>No projects posted yet</h3>
                <p class="text-muted">Launch your first AI project brief to start receiving specialist proposals.</p>
                <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary">Post AI Project</a>
            </div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:1.15rem;">
                <?php foreach ($projects as $proj): ?>
                    <article class="card">
                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:0.75rem;">
                            <div>
                                <span class="badge badge-purple"><?= e($proj['service_category']) ?> &middot; <?= e($proj['service_name']) ?></span>
                                <h2 style="margin-top:0.4rem; font-size:1.2rem;"><?= e($proj['project_title']) ?></h2>
                            </div>
                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                <?= status_badge($proj['project_status']) ?>
                                <a href="<?= e(base_url('client/post-project.php?edit=' . (int) $proj['project_id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                <?php if (!$proj['assignment_id']): ?>
                                    <form action="<?= e(base_url('actions/project_action.php')) ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_project">
                                        <input type="hidden" name="project_id" value="<?= (int) $proj['project_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this project permanently?">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p class="text-small text-muted"><?= nl2br(e($proj['description'])) ?></p>
                        <?php if (!empty($proj['requirements'])): ?>
                            <div class="text-small mb-2"><strong>Requirements:</strong> <?= e($proj['requirements']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($proj['attachment_path'])): ?>
                            <div class="text-small mb-2"><a href="<?= e(base_url($proj['attachment_path'])) ?>" target="_blank" rel="noopener">View Uploaded Specification File</a></div>
                        <?php endif; ?>

                        <?php if (!empty($skillsMap[$proj['project_id']])): ?>
                            <div class="chip-list">
                                <?php foreach ($skillsMap[$proj['project_id']] as $sn): ?>
                                    <span class="skill-chip"><?= e($sn) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex; flex-wrap:wrap; gap:1.5rem; font-size:0.88rem; padding:0.75rem 0; border-top:1px solid #f1f5f9;">
                            <span><strong>Budget:</strong> <?= e(format_currency($proj['budget'])) ?></span>
                            <span><strong>Deadline:</strong> <?= e(format_date($proj['deadline'])) ?></span>
                            <span><strong>Proposals:</strong> <a href="<?= e(base_url('client/proposals.php?project_id=' . (int) $proj['project_id'])) ?>"><?= (int) $proj['proposal_count'] ?> received</a></span>
                            <span><strong>Paid:</strong> <?= e(format_currency($proj['total_paid'])) ?></span>
                        </div>

                        <?php if ($proj['assignment_id']): ?>
                            <div style="padding:0.9rem; background:var(--surface-bg); border:1px solid var(--border); border-radius:8px; margin-top:0.5rem;">
                                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:0.5rem;">
                                    <div>
                                        <strong>Assigned Specialist:</strong> <?= e($proj['assigned_freelancer_name']) ?>
                                        &middot; <?= status_badge($proj['assignment_status']) ?>
                                    </div>
                                    <div style="display:flex; gap:0.5rem;">
                                        <?php if (in_array($proj['assignment_status'], ['ASSIGNED', 'IN_PROGRESS', 'SUBMITTED'], true)): ?>
                                            <form action="<?= e(base_url('actions/assignment_action.php')) ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="complete_assignment">
                                                <input type="hidden" name="assignment_id" value="<?= (int) $proj['assignment_id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm" data-confirm="Mark this assignment and project as COMPLETED?">Mark Completed</button>
                                            </form>
                                            <form action="<?= e(base_url('actions/assignment_action.php')) ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel_assignment">
                                                <input type="hidden" name="assignment_id" value="<?= (int) $proj['assignment_id'] ?>">
                                                <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Cancel assignment and reopen this project?">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill" style="width:<?= (int) $proj['progress_percent'] ?>%;"></div>
                                </div>
                                <div class="text-small text-muted mt-1">Delivery progress: <?= (int) $proj['progress_percent'] ?>%</div>

                                <?php if ($proj['project_status'] === 'COMPLETED' && !(int) $proj['client_reviewed']): ?>
                                    <form action="<?= e(base_url('actions/review_action.php')) ?>" method="POST" style="margin-top:0.85rem; padding-top:0.85rem; border-top:1px solid var(--border);" data-validate novalidate>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="project_id" value="<?= (int) $proj['project_id'] ?>">
                                        <strong class="text-small">Submit Freelancer Review</strong>
                                        <div style="display:flex; flex-wrap:wrap; gap:0.65rem; align-items:flex-end; margin-top:0.45rem;">
                                            <div style="width:160px;">
                                                <select name="rating" class="form-select" required>
                                                    <option value="5">5 &#9733; Excellent</option>
                                                    <option value="4">4 &#9733; Great</option>
                                                    <option value="3">3 &#9733; Good</option>
                                                    <option value="2">2 &#9733; Fair</option>
                                                    <option value="1">1 &#9733; Poor</option>
                                                </select>
                                            </div>
                                            <div style="flex:1 1 240px;">
                                                <input type="text" name="comment" class="form-control" required placeholder="Share verified feedback on quality and delivery...">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
                                        </div>
                                    </form>
                                <?php elseif ((int) $proj['client_reviewed']): ?>
                                    <div class="text-small mt-1" style="color:var(--success-fg);">&#10003; Review submitted for <?= e($proj['assigned_freelancer_name']) ?>.</div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
