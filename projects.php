<?php
/**
 * NexAI Public Explore Projects Directory
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db_connection();

$search    = trim($_GET['q'] ?? '');
$category  = trim($_GET['category'] ?? '');
$skillId   = (int) ($_GET['skill_id'] ?? 0);
$maxBudget = trim($_GET['max_budget'] ?? '');
$detailId  = (int) ($_GET['project_id'] ?? 0);

$categories = $pdo->query("SELECT DISTINCT service_category FROM Service ORDER BY service_category")->fetchAll(PDO::FETCH_COLUMN);
$allSkills  = $pdo->query("SELECT skill_id, skill_name FROM Skill ORDER BY skill_name")->fetchAll();

$sql = "
    SELECT DISTINCT pr.*, s.service_name, s.service_category,
           c.organisation_name, c.country,
           fn_project_proposal_count(pr.project_id) AS proposal_count
      FROM Project pr
      JOIN Service s ON pr.service_id = s.service_id
      JOIN Client c ON pr.client_id = c.client_id
      LEFT JOIN ProjectSkill ps ON pr.project_id = ps.project_id
     WHERE pr.project_status = 'OPEN'
";
$params = [];

if ($search !== '') {
    $sql .= " AND (pr.project_title LIKE ? OR pr.description LIKE ? OR s.service_name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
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
if ($maxBudget !== '' && is_numeric($maxBudget)) {
    $sql .= " AND pr.budget <= ?";
    $params[] = (float) $maxBudget;
}

$sql .= " ORDER BY pr.created_at DESC, pr.project_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Map required skills per project
$skillsByProject = [];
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
        $skillsByProject[$r['project_id']][] = $r;
    }
}

$selectedProject = null;
if ($detailId > 0) {
    $dStmt = $pdo->prepare("
        SELECT pr.*, s.service_name, s.service_category,
               c.organisation_name, c.contact_name, c.country,
               fn_project_proposal_count(pr.project_id) AS proposal_count
          FROM Project pr
          JOIN Service s ON pr.service_id = s.service_id
          JOIN Client c ON pr.client_id = c.client_id
         WHERE pr.project_id = ?
    ");
    $dStmt->execute([$detailId]);
    $selectedProject = $dStmt->fetch();
}

$pageTitle = 'Explore AI Projects';
$activePage = 'explore';
require __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.25rem;">
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Explore Open AI Projects</h1>
                <p>Search verified client opportunities by AI domain, required skills, and project budget.</p>
            </div>
            <?php if (current_role() === 'CLIENT'): ?>
                <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary"><?= icon('plus', 16) ?> Post a Project</a>
            <?php elseif (!is_logged_in()): ?>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary">Register to Submit Proposals</a>
            <?php endif; ?>
        </div>

        <form method="GET" action="<?= e(base_url('projects.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Keyword</label>
                <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search NLP, YOLOv8, RAG...">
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
                <label class="form-label" for="skill_id">Required Skill</label>
                <select id="skill_id" name="skill_id" class="form-select">
                    <option value="0">Any Skill</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= (int) $sk['skill_id'] ?>" <?= $skillId === (int) $sk['skill_id'] ? 'selected' : '' ?>>
                            <?= e($sk['skill_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="max_budget">Max Budget ($)</label>
                <input type="number" id="max_budget" name="max_budget" class="form-control" min="0" step="100" value="<?= e($maxBudget) ?>" placeholder="e.g. 5000">
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-ghost">Reset</a>
            </div>
        </form>

        <?php if ($selectedProject): ?>
            <div class="card mb-3" style="border-color: var(--indigo-600); background: #fafbff;">
                <div class="card-header">
                    <div>
                        <span class="badge badge-purple"><?= e($selectedProject['service_category']) ?></span>
                        <h2 style="margin-top:0.4rem;"><?= e($selectedProject['project_title']) ?></h2>
                    </div>
                    <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-ghost btn-sm">Close Details</a>
                </div>
                <p><?= nl2br(e($selectedProject['description'])) ?></p>
                <?php if (!empty($selectedProject['requirements'])): ?>
                    <div class="mb-2">
                        <strong>Technical Requirements &amp; Deliverables:</strong>
                        <p class="text-muted text-small mt-1"><?= nl2br(e($selectedProject['requirements'])) ?></p>
                    </div>
                <?php endif; ?>
                <div style="display:flex; flex-wrap:wrap; gap:1.5rem; margin-bottom:1rem; font-size:0.9rem;">
                    <span><strong>Client:</strong> <?= e($selectedProject['organisation_name']) ?> (<?= e($selectedProject['country']) ?>)</span>
                    <span><strong>Budget:</strong> <?= e(format_currency($selectedProject['budget'])) ?></span>
                    <span><strong>Deadline:</strong> <?= e(format_date($selectedProject['deadline'])) ?></span>
                    <span><strong>Proposals:</strong> <?= (int) $selectedProject['proposal_count'] ?></span>
                </div>
                <?php if (current_role() === 'FREELANCER'): ?>
                    <a href="<?= e(base_url('freelancer/projects.php?project_id=' . (int) $selectedProject['project_id'])) ?>" class="btn btn-primary">
                        Submit Proposal in Workspace
                    </a>
                <?php elseif (!is_logged_in()): ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn btn-primary">Sign In as Freelancer to Propose</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($projects)): ?>
            <div class="card text-center">
                <h3>No matching open projects found</h3>
                <p class="text-muted">Try adjusting your search keywords or clearing filters.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($projects as $proj): ?>
                    <article class="card card-hover" style="display:flex; flex-direction:column; justify-content:space-between;">
                        <div>
                            <div class="card-header" style="border:0; padding-bottom:0; margin-bottom:0.5rem;">
                                <span class="badge badge-primary"><?= e($proj['service_category']) ?></span>
                                <?= status_badge($proj['project_status']) ?>
                            </div>
                            <h3 class="card-title mb-1"><?= e($proj['project_title']) ?></h3>
                            <p class="text-muted text-small"><?= e(mb_strimwidth($proj['description'], 0, 130, '...')) ?></p>
                            <?php if (!empty($skillsByProject[$proj['project_id']])): ?>
                                <div class="chip-list">
                                    <?php foreach ($skillsByProject[$proj['project_id']] as $sk): ?>
                                        <span class="skill-chip"><?= e($sk['skill_name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div style="padding-top:0.85rem; margin-top:0.5rem; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <strong><?= e(format_currency($proj['budget'])) ?></strong>
                                <div class="text-muted" style="font-size:0.78rem;">Due <?= e(format_date($proj['deadline'])) ?> &middot; <?= (int) $proj['proposal_count'] ?> proposals</div>
                            </div>
                            <a href="<?= e(base_url('projects.php?project_id=' . (int) $proj['project_id'])) ?>" class="btn btn-outline btn-sm">View</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
