<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Manage AI Skills – TalentAI Admin';
$pageHeading    = 'Manage AI Skills Catalog';
$pageSubheading = 'Add, edit, or delete standardized AI skills used by freelancers and projects.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$categories = ['Machine Learning', 'Deep Learning', 'Natural Language Processing', 'Computer Vision', 'Generative AI', 'Data Analytics'];

$skills = $pdo->query("
    SELECT s.*, a.full_name AS admin_name,
           (SELECT COUNT(*) FROM FreelancerSkill fs WHERE fs.skill_id = s.skill_id) AS freelancer_uses,
           (SELECT COUNT(*) FROM ProjectSkill ps WHERE ps.skill_id = s.skill_id) AS project_uses
    FROM Skill s
    INNER JOIN Admin a ON s.admin_id = a.admin_id
    ORDER BY s.skill_category, s.skill_name
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="grid-2" style="grid-template-columns:0.8fr 1.2fr;">
    <div class="form-card">
        <h2 class="panel-title mb-2">Add New AI Skill</h2>
        <form method="POST" action="<?= e(url('actions/skill_action.php')) ?>" data-validate="true">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_skill">

            <div class="form-group">
                <label class="form-label" for="skillName">Skill Name <span class="required">*</span></label>
                <input type="text" id="skillName" name="skill_name" class="form-control" data-label="Skill Name" placeholder="e.g., Diffusion Models & LoRA" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="skillCategory">AI Category <span class="required">*</span></label>
                <select id="skillCategory" name="skill_category" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Add AI Skill</button>
        </form>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Existing AI Skills (<?= count($skills) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Skill Name</th>
                        <th>Category</th>
                        <th>Usage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($skills as $sk): ?>
                        <tr>
                            <td>
                                <form method="POST" action="<?= e(url('actions/skill_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_skill">
                                    <input type="hidden" name="skill_id" value="<?= (int)$sk['skill_id'] ?>">
                                    <input type="text" name="skill_name" class="form-control" style="width:185px;padding:6px 8px;font-size:0.84rem;" value="<?= e($sk['skill_name']) ?>" required>
                            </td>
                            <td>
                                    <select name="skill_category" class="form-control" style="width:165px;padding:6px 8px;font-size:0.84rem;">
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= e($cat) ?>" <?= $sk['skill_category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                            </td>
                            <td style="font-size:0.8rem;">
                                <?= (int)$sk['freelancer_uses'] ?> talent<br>
                                <?= (int)$sk['project_uses'] ?> projects
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                                    <form method="POST" action="<?= e(url('actions/skill_action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_skill">
                                        <input type="hidden" name="skill_id" value="<?= (int)$sk['skill_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete skill <?= e($sk['skill_name']) ?>?">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
