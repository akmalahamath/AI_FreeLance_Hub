<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'AI Services Catalog – TalentAI';

$selectedCategory = trim($_GET['category'] ?? '');
$searchQuery      = trim($_GET['q'] ?? '');

$categories = $pdo->query("SELECT DISTINCT service_category FROM Service ORDER BY service_category ASC")->fetchAll(PDO::FETCH_COLUMN);

$sql = "
    SELECT s.service_id, s.service_name, s.service_category, s.description,
           COUNT(DISTINCT fs.freelancer_id) AS specialist_count,
           COUNT(DISTINCT p.project_id) AS project_count
    FROM Service s
    LEFT JOIN FreelancerService fs ON s.service_id = fs.service_id
    LEFT JOIN Project p ON s.service_id = p.service_id
    WHERE 1=1
";
$params = [];
if ($selectedCategory !== '') {
    $sql .= " AND s.service_category = ?";
    $params[] = $selectedCategory;
}
if ($searchQuery !== '') {
    $sql .= " AND (s.service_name LIKE ? OR s.description LIKE ?)";
    $params[] = '%' . $searchQuery . '%';
    $params[] = '%' . $searchQuery . '%';
}
$sql .= " GROUP BY s.service_id, s.service_name, s.service_category, s.description ORDER BY s.service_category ASC, s.service_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>AI Services Catalog</h1>
        <p>Browse administrator-curated Artificial Intelligence service offerings supported by TalentAI specialists.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form method="GET" action="<?= e(url('services.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Search Services</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="e.g., RAG, YOLOv8, Forecasting..." value="<?= e($searchQuery) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="category">AI Category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-dark" style="width:100%;">Reset Filters</a>
            </div>
            <button type="submit" class="btn btn-primary">Filter Services</button>
        </form>

        <?php if (empty($services)): ?>
            <div class="panel empty-state">
                No AI services matched your filter criteria. <a href="<?= e(url('services.php')) ?>">View all services</a>.
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($services as $svc): ?>
                    <div class="card">
                        <div class="card-header-row">
                            <span class="badge badge-purple"><?= e($svc['service_category']) ?></span>
                            <span class="text-muted" style="font-size:0.82rem;"><?= (int)$svc['specialist_count'] ?> specialists</span>
                        </div>
                        <h3 class="card-title"><?= e($svc['service_name']) ?></h3>
                        <p class="card-text"><?= e($svc['description']) ?></p>
                        <div class="card-meta">
                            <span><?= (int)$svc['project_count'] ?> related projects</span>
                            <a href="<?= e(url('projects.php?service=' . (int)$svc['service_id'])) ?>">View Projects &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
