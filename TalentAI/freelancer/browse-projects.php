<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'Browse AI Projects – TalentAI';
$pageHeading    = 'Browse Published AI Projects';
$pageSubheading = 'Search projects by title, AI service, or required skill and submit proposals.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$q         = trim($_GET['q'] ?? '');
$serviceId = (int)($_GET['service_id'] ?? 0);
$skillId   = (int)($_GET['skill_id'] ?? 0);

$services = $pdo->query("SELECT service_id, service_name FROM Service ORDER BY service_name")->fetchAll();
$skills   = $pdo->query("SELECT skill_id, skill_name FROM Skill ORDER BY skill_name")->fetchAll();

$sql = "
    SELECT DISTINCT p.project_id, p.project_title, p.description, p.budget, p.deadline, p.project_status,
           c.organisation_name, c.country AS client_country,
           s.service_name, s.service_category,
           fn_project_proposal_count(p.project_id) AS proposal_count,
           (SELECT proposal_status FROM Proposal pr2 WHERE pr2.project_id = p.project_id AND pr2.freelancer_id = ? LIMIT 1) AS my_proposal_status
    FROM Project p
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Service s ON p.service_id = s.service_id
    LEFT JOIN ProjectSkill ps ON p.project_id = ps.project_id
    WHERE 1=1
";
$params = [$freelancerId];
if ($q !== '') {
    $sql .= " AND (p.project_title LIKE ? OR p.description LIKE ? OR s.service_name LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($serviceId > 0) {
    $sql .= " AND p.service_id = ?";
    $params[] = $serviceId;
}
if ($skillId > 0) {
    $sql .= " AND ps.skill_id = ?";
    $params[] = $skillId;
}
$sql .= " ORDER BY FIELD(p.project_status, 'Open', 'In Progress', 'Completed', 'Cancelled'), p.project_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

$projectSkills = [];
if (!empty($projects)) {
    $ids = array_column($projects, 'project_id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $skStmt = $pdo->prepare("
        SELECT ps.project_id, sk.skill_name
        FROM ProjectSkill ps
        INNER JOIN Skill sk ON ps.skill_id = sk.skill_id
        WHERE ps.project_id IN ($ph)
    ");
    $skStmt->execute($ids);
    foreach ($skStmt->fetchAll() as $row) {
        $projectSkills[$row['project_id']][] = $row['skill_name'];
    }
}

require __DIR__ . '/../includes/header.php';
?>

<form method="GET" action="<?= e(url('freelancer/browse-projects.php')) ?>" class="filter-bar">
    <div class="form-group">
        <label class="form-label" for="q">Search Title or Keyword</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="e.g., RAG, YOLOv8, Forecasting..." value="<?= e($q) ?>">
    </div>
    <div class="form-group">
        <label class="form-label" for="service_id">AI Service</label>
        <select id="service_id" name="service_id" class="form-control">
            <option value="">All Services</option>
            <?php foreach ($services as $sv): ?>
                <option value="<?= (int)$sv['service_id'] ?>" <?= $serviceId === (int)$sv['service_id'] ? 'selected' : '' ?>><?= e($sv['service_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label" for="skill_id">Required Skill</label>
        <select id="skill_id" name="skill_id" class="form-control">
            <option value="">All Skills</option>
            <?php foreach ($skills as $sk): ?>
                <option value="<?= (int)$sk['skill_id'] ?>" <?= $skillId === (int)$sk['skill_id'] ? 'selected' : '' ?>><?= e($sk['skill_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
</form>

<?php if (empty($projects)): ?>
    <div class="panel empty-state">No projects found matching your criteria.</div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($projects as $proj): ?>
            <div class="card">
                <div class="card-header-row">
                    <span class="badge <?= e(status_badge_class($proj['project_status'])) ?>"><?= e($proj['project_status']) ?></span>
                    <span class="badge badge-purple"><?= e($proj['service_name']) ?></span>
                </div>
                <h3 class="card-title"><?= e($proj['project_title']) ?></h3>
                <p class="card-text"><?= e($proj['description']) ?></p>
                <?php if (!empty($projectSkills[$proj['project_id']])): ?>
                    <div class="tag-list">
                        <?php foreach ($projectSkills[$proj['project_id']] as $skName): ?>
                            <span class="tag"><?= e($skName) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="card-meta">
                    <div>
                        <strong><?= e(format_money($proj['budget'])) ?></strong> &middot;
                        <?= e($proj['organisation_name']) ?> &middot; Due <?= e(format_date($proj['deadline'])) ?>
                    </div>
                    <div class="table-actions">
                        <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$proj['project_id'])) ?>" class="btn btn-outline-dark btn-sm">Details</a>
                        <?php if ($proj['my_proposal_status']): ?>
                            <span class="badge <?= e(status_badge_class($proj['my_proposal_status'])) ?>">Applied (<?= e($proj['my_proposal_status']) ?>)</span>
                        <?php elseif ($proj['project_status'] === 'Open'): ?>
                            <a href="<?= e(url('freelancer/submit-proposal.php?project_id=' . (int)$proj['project_id'])) ?>" class="btn btn-primary btn-sm">Submit Proposal</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
