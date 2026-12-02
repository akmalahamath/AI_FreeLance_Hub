<?php
/**
 * NexAI Admin AI Skills Catalogue Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');
$pdo = get_db_connection();

$editId = (int) ($_GET['edit'] ?? 0);
$editingSkill = null;
if ($editId > 0) {
    $st = $pdo->prepare("SELECT * FROM Skill WHERE skill_id = ?");
    $st->execute([$editId]);
    $editingSkill = $st->fetch();
}

$skills = $pdo->query("
    SELECT sk.*, a.full_name AS admin_name,
           (SELECT COUNT(*) FROM FreelancerSkill fs WHERE fs.skill_id = sk.skill_id) AS freelancer_count,
           (SELECT COUNT(*) FROM ProjectSkill ps WHERE ps.skill_id = sk.skill_id) AS project_count
      FROM Skill sk
      JOIN Admin a ON sk.admin_id = a.admin_id
     ORDER BY sk.skill_category, sk.skill_name
")->fetchAll();

$skillCategories = [
    'Machine Learning', 'Deep Learning', 'Natural Language Processing',
    'Computer Vision', 'Generative AI', 'Data Analytics', 'MLOps & Deployment', 'Other'
];

$pageTitle = 'Manage AI Skills';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>AI Skills Catalogue</h1>
                <p>Create, edit, and organize technical AI skills used across freelancer profiles and project briefs.</p>
            </div>
        </div>

        <div class="grid-2" style="grid-template-columns: 0.85fr 1.15fr; align-items:start;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><?= $editingSkill ? 'Edit AI Skill' : 'Add New AI Skill' ?></h2>
                    <?php if ($editingSkill): ?>
                        <a href="<?= e(base_url('admin/skills.php')) ?>" class="btn btn-ghost btn-sm">Cancel</a>
                    <?php endif; ?>
                </div>
                <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editingSkill ? 'update_skill' : 'create_skill' ?>">
                    <?php if ($editingSkill): ?>
                        <input type="hidden" name="skill_id" value="<?= (int) $editingSkill['skill_id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label" for="skill_name">Skill Name</label>
                        <input type="text" id="skill_name" name="skill_name" class="form-control" required
                               value="<?= e($editingSkill['skill_name'] ?? '') ?>" placeholder="e.g. LangGraph Multi-Agent">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="skill_category">AI Category</label>
                        <select id="skill_category" name="skill_category" class="form-select">
                            <?php foreach ($skillCategories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($editingSkill['skill_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" class="form-textarea" rows="3" placeholder="Brief technical scope of this skill..."><?= e($editingSkill['description'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= $editingSkill ? 'Update Skill' : 'Add AI Skill' ?></button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Registered Skills (<?= count($skills) ?>)</h2>
                    <input type="search" class="form-control" style="max-width:210px;" placeholder="Filter skills..." data-live-filter=".skill-row">
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Skill</th><th>Category</th><th>Usage</th><th>Managed By</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($skills as $sk): ?>
                            <tr class="skill-row">
                                <td><strong><?= e($sk['skill_name']) ?></strong><br><small class="text-muted"><?= e($sk['description']) ?></small></td>
                                <td><span class="badge badge-primary"><?= e($sk['skill_category']) ?></span></td>
                                <td class="text-small"><?= (int) $sk['freelancer_count'] ?> talent &middot; <?= (int) $sk['project_count'] ?> projects</td>
                                <td class="text-small text-muted"><?= e($sk['admin_name']) ?></td>
                                <td style="display:flex; gap:0.35rem;">
                                    <a href="<?= e(base_url('admin/skills.php?edit=' . (int) $sk['skill_id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_skill">
                                        <input type="hidden" name="skill_id" value="<?= (int) $sk['skill_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete skill '<?= e($sk['skill_name']) ?>'?">Del</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
