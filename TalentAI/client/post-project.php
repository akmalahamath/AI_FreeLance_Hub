<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$pageTitle      = 'Post AI Project – TalentAI';
$pageHeading    = 'Post a New AI Project';
$pageSubheading = 'Define your scope, select an AI service category, and tag required skills via ProjectSkill.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$services = $pdo->query("SELECT service_id, service_name, service_category FROM Service ORDER BY service_category, service_name")->fetchAll();
$skills   = $pdo->query("SELECT skill_id, skill_name, skill_category FROM Skill ORDER BY skill_category, skill_name")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="form-card" style="max-width:860px;">
    <form method="POST" action="<?= e(url('actions/project_action.php')) ?>" enctype="multipart/form-data" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_project">

        <div class="form-grid">
            <div class="form-group full-width">
                <label class="form-label" for="projectTitle">Project Title <span class="required">*</span></label>
                <input type="text" id="projectTitle" name="project_title" class="form-control" data-label="Project Title" placeholder="e.g., Enterprise RAG Knowledge Assistant for Legal Contracts" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="serviceId">Required AI Service <span class="required">*</span></label>
                <select id="serviceId" name="service_id" class="form-control" data-label="AI Service" required>
                    <option value="">-- Select AI Service --</option>
                    <?php foreach ($services as $sv): ?>
                        <option value="<?= (int)$sv['service_id'] ?>"><?= e($sv['service_category'] . ' — ' . $sv['service_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="budget">Budget (USD) <span class="required">*</span></label>
                <input type="number" id="budget" name="budget" class="form-control" data-label="Budget" step="0.01" min="50" placeholder="e.g., 6500.00" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="deadline">Target Deadline <span class="required">*</span></label>
                <input type="date" id="deadline" name="deadline" class="form-control" data-label="Deadline" min="<?= date('Y-m-d') ?>" required>
                <div class="field-error"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="projectFile">Brief Attachment (Optional: PDF, TXT, MD, CSV, PNG, JPG &le; 5 MB)</label>
                <input type="file" id="projectFile" name="project_file" class="form-control">
            </div>

            <div class="form-group full-width">
                <label class="form-label" for="description">Project Scope &amp; Deliverables <span class="required">*</span></label>
                <textarea id="description" name="description" class="form-control" data-label="Project Description" minlength="15" rows="5" placeholder="Describe dataset availability, evaluation metrics, deployment constraints, and expected outputs..." required></textarea>
                <div class="field-error"></div>
            </div>

            <div class="form-group full-width">
                <label class="form-label">Required AI Skills <span class="required">*</span></label>
                <div class="chip-grid">
                    <?php foreach ($skills as $sk): ?>
                        <label class="chip-option">
                            <input type="checkbox" name="skill_ids[]" value="<?= (int)$sk['skill_id'] ?>">
                            <span><strong><?= e($sk['skill_name']) ?></strong><br><small class="text-muted"><?= e($sk['skill_category']) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="table-actions mt-2">
            <button type="submit" class="btn btn-primary">Publish AI Project</button>
            <a href="<?= e(url('client/my-projects.php')) ?>" class="btn btn-outline-dark">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
