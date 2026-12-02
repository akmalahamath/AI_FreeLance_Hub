<?php
/**
 * NexAI Freelancer Project Browser & Proposal Submission
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');
$pdo = get_db_connection();
$freelancerId = current_user()['id'];

$search    = trim($_GET['q'] ?? '');
$category  = trim($_GET['category'] ?? '');
$skillId   = (int) ($_GET['skill_id'] ?? 0);
$minBudget = trim($_GET['min_budget'] ?? '');
$projectId = (int) ($_GET['project_id'] ?? 0);

$categories = $pdo->query("SELECT DISTINCT service_category FROM Service ORDER BY service_category")->fetchAll(PDO::FETCH_COLUMN);
$allSkills  = $pdo->query("SELECT skill_id, skill_name FROM Skill ORDER BY skill_name")->fetchAll();

$sql = "
    SELECT DISTINCT pr.*, s.service_name, s.service_category, c.organisation_name, c.country,
           fn_project_proposal_count(pr.project_id) AS proposal_count,
           (SELECT prop.proposal_status FROM Proposal prop WHERE prop.project_id = pr.project_id AND prop.freelancer_id = ? LIMIT 1) AS my_proposal_status
      FROM Project pr
      JOIN Service s ON pr.service_id = s.service_id
      JOIN Client c ON pr.client_id = c.client_id
      LEFT JOIN ProjectSkill ps ON pr.project_id = ps.project_id
     WHERE pr.project_status = 'OPEN'
";
$params = [$freelancerId];

if ($search !== '') {
    $sql .= " AND (pr.project_title LIKE ? OR pr.description LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($category !== '') {
    $sql .= " AND s.service_category = ?";
    $params[] = $category;
}
if ($skillId > 0) {
    $sql .= " AND ps.skill_id = ?";
    $params[] = $skillId;
}
if ($minBudget !== '' && is_numeric($minBudget)) {
    $sql .= " AND pr.budget >= ?";
    $params[] = (float) $minBudget;
}

$sql .= " ORDER BY pr.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Map required skills
$skillsMap = [];
if (!empty($projects)) {
    $ids = array_column($projects, 'project_id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $skStmt = $pdo->prepare("
        SELECT ps.project_id, sk.skill_name, ps.required_level
          FROM ProjectSkill ps
          JOIN Skill sk ON ps.skill_id = sk.skill_id
         WHERE ps.project_id IN ($ph)
    ");
    $skStmt->execute($ids);
    foreach ($skStmt->fetchAll() as $r) {
        $skillsMap[$r['project_id']][] = $r;
    }
}

$detailProject = null;
if ($projectId > 0) {
    $dStmt = $pdo->prepare("
        SELECT pr.*, s.service_name, s.service_category, c.organisation_name, c.contact_name, c.country,
               (SELECT proposal_status FROM Proposal WHERE project_id = pr.project_id AND freelancer_id = ? LIMIT 1) AS my_proposal_status
          FROM Project pr
          JOIN Service s ON pr.service_id = s.service_id
          JOIN Client c ON pr.client_id = c.client_id
         WHERE pr.project_id = ?
    ");
    $dStmt->execute([$freelancerId, $projectId]);
    $detailProject = $dStmt->fetch();
}

$pageTitle = 'Browse AI Projects';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Browse Open AI Projects</h1>
                <p>Filter client projects and submit proposals with your timeline and technical approach.</p>
            </div>
        </div>

        <form method="GET" action="<?= e(base_url('freelancer/projects.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Search</label>
                <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Title or keyword...">
            </div>
            <div class="form-group">
                <label class="form-label" for="category">AI Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="skill_id">Skill</label>
                <select id="skill_id" name="skill_id" class="form-select">
                    <option value="0">All Skills</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= (int) $sk['skill_id'] ?>" <?= $skillId === (int) $sk['skill_id'] ? 'selected' : '' ?>><?= e($sk['skill_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="min_budget">Min Budget ($)</label>
                <input type="number" id="min_budget" name="min_budget" class="form-control" min="0" step="100" value="<?= e($minBudget) ?>" placeholder="e.g. 2000">
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= e(base_url('freelancer/projects.php')) ?>" class="btn btn-ghost">Reset</a>
            </div>
        </form>

        <?php if ($detailProject): ?>
            <div class="card mb-3" style="border-color:var(--indigo-600);">
                <div class="card-header">
                    <div>
                        <span class="badge badge-purple"><?= e($detailProject['service_category']) ?> &middot; <?= e($detailProject['service_name']) ?></span>
                        <h2 style="margin-top:0.35rem;"><?= e($detailProject['project_title']) ?></h2>
                    </div>
                    <a href="<?= e(base_url('freelancer/projects.php')) ?>" class="btn btn-ghost btn-sm">Close</a>
                </div>
                <p><?= nl2br(e($detailProject['description'])) ?></p>
                <?php if (!empty($detailProject['requirements'])): ?>
                    <div class="mb-2">
                        <strong>Technical Requirements:</strong>
                        <p class="text-muted text-small mt-1"><?= nl2br(e($detailProject['requirements'])) ?></p>
                    </div>
                <?php endif; ?>
                <?php if (!empty($detailProject['attachment_path'])): ?>
                    <p class="text-small"><a href="<?= e(base_url($detailProject['attachment_path'])) ?>" target="_blank" rel="noopener">Download Project Specification Attachment</a></p>
                <?php endif; ?>
                <div style="display:flex; flex-wrap:wrap; gap:1.5rem; margin-bottom:1rem; font-size:0.9rem;">
                    <span><strong>Client:</strong> <?= e($detailProject['organisation_name']) ?> (<?= e($detailProject['country']) ?>)</span>
                    <span><strong>Budget:</strong> <?= e(format_currency($detailProject['budget'])) ?></span>
                    <span><strong>Deadline:</strong> <?= e(format_date($detailProject['deadline'])) ?></span>
                </div>

                <?php if (!empty($detailProject['my_proposal_status'])): ?>
                    <div class="alert alert-info">
                        <span>You already submitted a proposal for this project (Status: <strong><?= e($detailProject['my_proposal_status']) ?></strong>).</span>
                        <a href="<?= e(base_url('freelancer/proposals.php')) ?>" class="btn btn-outline btn-sm">View Proposals</a>
                    </div>
                <?php elseif ($detailProject['project_status'] === 'OPEN'): ?>
                    <form action="<?= e(base_url('actions/proposal_action.php')) ?>" method="POST" style="padding-top:1rem; border-top:1px solid var(--border);" data-validate novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_proposal">
                        <input type="hidden" name="project_id" value="<?= (int) $detailProject['project_id'] ?>">
                        <h3 class="mb-2">Submit Your Proposal</h3>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="proposed_amount">Proposed Bid (USD)</label>
                                <input type="number" id="proposed_amount" name="proposed_amount" class="form-control" step="0.01" min="1" data-positive required value="<?= e((string) $detailProject['budget']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="estimated_days">Estimated Delivery (Days)</label>
                                <input type="number" id="estimated_days" name="estimated_days" class="form-control" min="1" data-positive required value="14">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="proposal_description">Technical Approach &amp; Deliverables</label>
                            <textarea id="proposal_description" name="proposal_description" class="form-textarea" rows="4" required placeholder="Outline your model architecture, evaluation metrics, and milestone plan..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Proposal</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($projects)): ?>
            <div class="card text-center">
                <h3>No matching open projects</h3>
                <p class="text-muted">Adjust your filters or check back shortly for new client postings.</p>
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($projects as $proj): ?>
                    <article class="card card-hover" style="display:flex; flex-direction:column; justify-content:space-between;">
                        <div>
                            <div class="card-header" style="border:0; padding-bottom:0; margin-bottom:0.45rem;">
                                <span class="badge badge-primary"><?= e($proj['service_category']) ?></span>
                                <?php if ($proj['my_proposal_status']): ?>
                                    <span class="badge badge-purple">Proposed: <?= e($proj['my_proposal_status']) ?></span>
                                <?php else: ?>
                                    <?= status_badge($proj['project_status']) ?>
                                <?php endif; ?>
                            </div>
                            <h3 class="card-title mb-1"><?= e($proj['project_title']) ?></h3>
                            <p class="text-muted text-small"><?= e(mb_strimwidth($proj['description'], 0, 150, '...')) ?></p>
                            <?php if (!empty($skillsMap[$proj['project_id']])): ?>
                                <div class="chip-list">
                                    <?php foreach ($skillsMap[$proj['project_id']] as $sk): ?>
                                        <span class="skill-chip"><?= e($sk['skill_name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div style="padding-top:0.85rem; margin-top:0.5rem; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <strong><?= e(format_currency($proj['budget'])) ?></strong>
                                <div class="text-muted" style="font-size:0.78rem;"><?= e($proj['organisation_name']) ?> &middot; Due <?= e(format_date($proj['deadline'])) ?></div>
                            </div>
                            <a href="<?= e(base_url('freelancer/projects.php?project_id=' . (int) $proj['project_id'])) ?>" class="btn btn-primary btn-sm">
                                <?= $proj['my_proposal_status'] ? 'View Details' : 'View & Propose' ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
