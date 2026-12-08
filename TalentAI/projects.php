<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Browse AI Projects – TalentAI';

$q         = trim($_GET['q'] ?? '');
$serviceId = (int)($_GET['service'] ?? 0);
$skillId   = (int)($_GET['skill'] ?? 0);

$servicesList = $pdo->query("SELECT service_id, service_name FROM Service ORDER BY service_name ASC")->fetchAll();
$skillsList   = $pdo->query("SELECT skill_id, skill_name FROM Skill ORDER BY skill_name ASC")->fetchAll();

$sql = "
    SELECT DISTINCT p.project_id, p.project_title, p.description, p.budget, p.deadline, p.project_status,
           c.organisation_name, c.country AS client_country,
           s.service_name, s.service_category,
           fn_project_proposal_count(p.project_id) AS proposal_count
    FROM Project p
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Service s ON p.service_id = s.service_id
    LEFT JOIN ProjectSkill ps ON p.project_id = ps.project_id
    WHERE 1=1
";
$params = [];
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

$projectSkillsMap = [];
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
        $projectSkillsMap[$row['project_id']][] = $row['skill_name'];
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>AI Projects Directory</h1>
        <p>Discover real-world Machine Learning, Deep Learning, Computer Vision, NLP, and Generative AI projects posted by organizations.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form method="GET" action="<?= e(url('projects.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Search Projects</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Search by title, description, or service..." value="<?= e($q) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="service">AI Service</label>
                <select id="service" name="service" class="form-control">
                    <option value="">All Services</option>
                    <?php foreach ($servicesList as $sv): ?>
                        <option value="<?= (int)$sv['service_id'] ?>" <?= $serviceId === (int)$sv['service_id'] ? 'selected' : '' ?>><?= e($sv['service_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="skill">Required Skill</label>
                <select id="skill" name="skill" class="form-control">
                    <option value="">All Skills</option>
                    <?php foreach ($skillsList as $sk): ?>
                        <option value="<?= (int)$sk['skill_id'] ?>" <?= $skillId === (int)$sk['skill_id'] ? 'selected' : '' ?>><?= e($sk['skill_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <?php if (empty($projects)): ?>
            <div class="panel empty-state">
                No projects matched your filters. <a href="<?= e(url('projects.php')) ?>">Clear all filters</a>.
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($projects as $proj): ?>
                    <div class="card">
                        <div class="card-header-row">
                            <span class="badge <?= e(status_badge_class($proj['project_status'])) ?>"><?= e($proj['project_status']) ?></span>
                            <span class="badge badge-purple"><?= e($proj['service_category']) ?></span>
                        </div>
                        <h3 class="card-title"><?= e($proj['project_title']) ?></h3>
                        <p class="card-text"><?= e($proj['description']) ?></p>
                        <?php if (!empty($projectSkillsMap[$proj['project_id']])): ?>
                            <div class="tag-list">
                                <?php foreach ($projectSkillsMap[$proj['project_id']] as $skName): ?>
                                    <span class="tag"><?= e($skName) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="card-meta">
                            <div>
                                <strong><?= e(format_money($proj['budget'])) ?></strong> &middot;
                                <?= e($proj['organisation_name']) ?> (<?= e($proj['client_country']) ?>) &middot;
                                Deadline: <?= e(format_date($proj['deadline'])) ?>
                            </div>
                            <?php if (current_user_role() === 'freelancer'): ?>
                                <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$proj['project_id'])) ?>" class="btn btn-primary btn-sm">View &amp; Propose</a>
                            <?php elseif (current_user_role() === 'client'): ?>
                                <a href="<?= e(url('client/my-projects.php')) ?>" class="btn btn-outline-dark btn-sm">Client Workspace</a>
                            <?php else: ?>
                                <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-dark btn-sm">Sign in to Apply</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
