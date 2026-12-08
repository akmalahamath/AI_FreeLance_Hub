<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My AI Skills – TalentAI';
$pageHeading    = 'Manage My AI Skills';
$pageSubheading = 'Select skills from the platform Skill catalog and set your proficiency level.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$allSkills = $pdo->query("SELECT skill_id, skill_name, skill_category FROM Skill ORDER BY skill_category, skill_name")->fetchAll();

$myStmt = $pdo->prepare("
    SELECT fs.skill_id, fs.proficiency_level, s.skill_name, s.skill_category
    FROM FreelancerSkill fs
    INNER JOIN Skill s ON fs.skill_id = s.skill_id
    WHERE fs.freelancer_id = ?
    ORDER BY s.skill_category, s.skill_name
");
$myStmt->execute([$freelancerId]);
$mySkills = $myStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="grid-2">
    <div class="form-card">
        <h2 class="panel-title mb-2">Add or Update Skill</h2>
        <form method="POST" action="<?= e(url('actions/skill_action.php')) ?>" data-validate="true">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_freelancer_skill">

            <div class="form-group">
                <label class="form-label" for="skillId">AI Skill <span class="required">*</span></label>
                <select id="skillId" name="skill_id" class="form-control" data-label="AI Skill" required>
                    <option value="">-- Choose an AI Skill --</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= (int)$sk['skill_id'] ?>"><?= e($sk['skill_category'] . ' — ' . $sk['skill_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="proficiency">Proficiency Level <span class="required">*</span></label>
                <select id="proficiency" name="proficiency_level" class="form-control" required>
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate" selected>Intermediate</option>
                    <option value="Advanced">Advanced</option>
                    <option value="Expert">Expert</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Save Skill</button>
        </form>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Selected Skills (<?= count($mySkills) ?>)</h2>
        </div>
        <?php if (empty($mySkills)): ?>
            <div class="empty-state">No skills selected yet. Add your first AI skill on the left.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Skill</th><th>Category</th><th>Proficiency</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mySkills as $ms): ?>
                            <tr>
                                <td><strong><?= e($ms['skill_name']) ?></strong></td>
                                <td><?= e($ms['skill_category']) ?></td>
                                <td><span class="badge <?= e(status_badge_class($ms['proficiency_level'])) ?>"><?= e($ms['proficiency_level']) ?></span></td>
                                <td>
                                    <form method="POST" action="<?= e(url('actions/skill_action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove_freelancer_skill">
                                        <input type="hidden" name="skill_id" value="<?= (int)$ms['skill_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this skill from your profile?">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
