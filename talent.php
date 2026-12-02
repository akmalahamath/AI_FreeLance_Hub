<?php
/**
 * NexAI Public Find AI Talent Directory
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db_connection();

$search  = trim($_GET['q'] ?? '');
$skillId = (int) ($_GET['skill_id'] ?? 0);
$avail   = trim($_GET['availability'] ?? '');

$allSkills = $pdo->query("SELECT skill_id, skill_name FROM Skill ORDER BY skill_name")->fetchAll();

$sql = "
    SELECT DISTINCT v.*
      FROM vw_freelancer_summary v
      LEFT JOIN FreelancerSkill fs ON v.freelancer_id = fs.freelancer_id
     WHERE v.account_status = 'ACTIVE'
";
$params = [];

if ($search !== '') {
    $sql .= " AND (v.full_name LIKE ? OR v.professional_title LIKE ? OR v.country LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($skillId > 0) {
    $sql .= " AND fs.skill_id = ?";
    $params[] = $skillId;
}
if ($avail !== '') {
    $sql .= " AND v.availability_status = ?";
    $params[] = $avail;
}

$sql .= " ORDER BY v.avg_rating DESC, v.completed_assignments DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$freelancers = $stmt->fetchAll();

$skillsMap = [];
if (!empty($freelancers)) {
    $ids = array_column($freelancers, 'freelancer_id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $skStmt = $pdo->prepare("
        SELECT fs.freelancer_id, sk.skill_name, fs.proficiency_level
          FROM FreelancerSkill fs
          JOIN Skill sk ON fs.skill_id = sk.skill_id
         WHERE fs.freelancer_id IN ($ph)
    ");
    $skStmt->execute($ids);
    foreach ($skStmt->fetchAll() as $r) {
        $skillsMap[$r['freelancer_id']][] = $r;
    }
}

$pageTitle = 'Find AI Talent';
$activePage = 'talent';
require __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.25rem;">
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Find Vetted AI Talent</h1>
                <p>Browse AI engineers, machine learning researchers, and generative AI specialists.</p>
            </div>
            <?php if (current_role() === 'CLIENT'): ?>
                <a href="<?= e(base_url('client/post-project.php')) ?>" class="btn btn-primary"><?= icon('plus', 16) ?> Post a Project</a>
            <?php else: ?>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary">Join as AI Talent</a>
            <?php endif; ?>
        </div>

        <form method="GET" action="<?= e(base_url('talent.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Name, Title, or Country</label>
                <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search NLP, Sri Lanka, Vision...">
            </div>
            <div class="form-group">
                <label class="form-label" for="skill_id">Core AI Skill</label>
                <select id="skill_id" name="skill_id" class="form-select">
                    <option value="0">All Skills</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= (int) $sk['skill_id'] ?>" <?= $skillId === (int) $sk['skill_id'] ? 'selected' : '' ?>>
                            <?= e($sk['skill_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="availability">Availability</label>
                <select id="availability" name="availability" class="form-select">
                    <option value="">Any Status</option>
                    <option value="AVAILABLE" <?= $avail === 'AVAILABLE' ? 'selected' : '' ?>>Available</option>
                    <option value="BUSY" <?= $avail === 'BUSY' ? 'selected' : '' ?>>Busy</option>
                </select>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="<?= e(base_url('talent.php')) ?>" class="btn btn-ghost">Reset</a>
            </div>
        </form>

        <?php if (empty($freelancers)): ?>
            <div class="card text-center">
                <h3>No matching AI specialists found</h3>
                <p class="text-muted">Try widening your skill or availability filter.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($freelancers as $fl): ?>
                    <article class="card card-hover" style="display:flex; flex-direction:column; justify-content:space-between;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:0.85rem;">
                                <div style="display:flex; align-items:center; gap:0.75rem;">
                                    <?php if (!empty($fl['profile_image'])): ?>
                                        <img src="<?= e(base_url($fl['profile_image'])) ?>" alt="<?= e($fl['full_name']) ?>" class="avatar-circle">
                                    <?php else: ?>
                                        <div class="avatar-circle"><?= e(strtoupper(substr($fl['full_name'], 0, 1))) ?></div>
                                    <?php endif; ?>
                                    <div>
                                        <h3 class="card-title"><?= e($fl['full_name']) ?></h3>
                                        <div class="text-muted text-small"><?= e($fl['country']) ?></div>
                                    </div>
                                </div>
                                <?= status_badge($fl['availability_status']) ?>
                            </div>
                            <p class="text-small" style="font-weight:600; color:var(--indigo-600); margin-bottom:0.5rem;">
                                <?= e($fl['professional_title'] ?: 'AI Engineer') ?>
                            </p>
                            <?php if (!empty($skillsMap[$fl['freelancer_id']])): ?>
                                <div class="chip-list">
                                    <?php foreach (array_slice($skillsMap[$fl['freelancer_id']], 0, 4) as $sk): ?>
                                        <span class="skill-chip"><?= e($sk['skill_name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div style="padding-top:0.85rem; margin-top:0.65rem; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center; font-size:0.88rem;">
                            <span><strong><?= e(format_currency($fl['hourly_rate'])) ?></strong>/hr</span>
                            <span>&#9733; <?= number_format((float) $fl['avg_rating'], 1) ?> &middot; <?= (int) $fl['completed_assignments'] ?> completed</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
