<?php
/**
 * NexAI Client Post / Edit AI Project
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');
$pdo = get_db_connection();
$clientId = current_user()['id'];

$editId = (int) ($_GET['edit'] ?? 0);
$editingProject = null;
$selectedSkills = [];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM Project WHERE project_id = ? AND client_id = ?");
    $stmt->execute([$editId, $clientId]);
    $editingProject = $stmt->fetch();
    if (!$editingProject) {
        set_flash('danger', 'Project not found or you do not have permission to edit it.');
        redirect('client/projects.php');
    }
    $skStmt = $pdo->prepare("SELECT skill_id FROM ProjectSkill WHERE project_id = ?");
    $skStmt->execute([$editId]);
    $selectedSkills = array_map('intval', $skStmt->fetchAll(PDO::FETCH_COLUMN));
}

$services = $pdo->query("SELECT service_id, service_name, service_category FROM Service ORDER BY service_category, service_name")->fetchAll();
$skills   = $pdo->query("SELECT skill_id, skill_name, skill_category FROM Skill ORDER BY skill_category, skill_name")->fetchAll();

$pageTitle = $editingProject ? 'Edit AI Project' : 'Post New AI Project';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1><?= $editingProject ? 'Edit AI Project' : 'Post a New AI Project' ?></h1>
                <p>Specify your AI service domain, technical requirements, budget, and required specialist skills.</p>
            </div>
            <a href="<?= e(base_url('client/projects.php')) ?>" class="btn btn-outline btn-sm">Back to My Projects</a>
        </div>

        <div class="card">
            <form action="<?= e(base_url('actions/project_action.php')) ?>" method="POST" enctype="multipart/form-data" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editingProject ? 'update_project' : 'create_project' ?>">
                <?php if ($editingProject): ?>
                    <input type="hidden" name="project_id" value="<?= (int) $editingProject['project_id'] ?>">
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="project_title">Project Title</label>
                        <input type="text" id="project_title" name="project_title" class="form-control" required
                               value="<?= e($editingProject['project_title'] ?? '') ?>"
                               placeholder="e.g. Enterprise RAG Document Assistant">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="service_id">AI Service Category</label>
                        <select id="service_id" name="service_id" class="form-select" required>
                            <option value="">Select AI Service...</option>
                            <?php foreach ($services as $sv): ?>
                                <option value="<?= (int) $sv['service_id'] ?>"
                                    <?= ((int) ($editingProject['service_id'] ?? 0) === (int) $sv['service_id']) ? 'selected' : '' ?>>
                                    <?= e($sv['service_name']) ?> (<?= e($sv['service_category']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="budget">Target Budget (USD)</label>
                        <input type="number" id="budget" name="budget" class="form-control" min="1" step="0.01" data-positive required
                               value="<?= e((string) ($editingProject['budget'] ?? '3000')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="deadline">Target Deadline</label>
                        <input type="date" id="deadline" name="deadline" class="form-control" required
                               value="<?= e($editingProject['deadline'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                    </div>
                </div>

                <?php if ($editingProject): ?>
                    <div class="form-group">
                        <label class="form-label" for="project_status">Project Status</label>
                        <select id="project_status" name="project_status" class="form-select">
                            <?php foreach (['OPEN', 'IN_PROGRESS', 'COMPLETED', 'ON_HOLD', 'CANCELLED'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $editingProject['project_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="description">Project Overview &amp; Objectives</label>
                    <textarea id="description" name="description" class="form-textarea" rows="4" required
                              placeholder="Explain the business problem, dataset context, and expected AI solution..."><?= e($editingProject['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="requirements">Technical Requirements &amp; Acceptance Criteria</label>
                    <textarea id="requirements" name="requirements" class="form-textarea" rows="3"
                              placeholder="Accuracy targets, latency bounds, deployment stack (Docker/ONNX/FastAPI)..."><?= e($editingProject['requirements'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Required AI Skills</label>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:0.5rem; padding:0.85rem; border:1px solid var(--border); border-radius:8px; background:var(--surface-bg);">
                        <?php foreach ($skills as $sk): ?>
                            <label style="display:flex; align-items:center; gap:0.45rem; font-size:0.88rem; cursor:pointer;">
                                <input type="checkbox" name="skill_ids[]" value="<?= (int) $sk['skill_id'] ?>"
                                       <?= in_array((int) $sk['skill_id'], $selectedSkills, true) ? 'checked' : '' ?>>
                                <span><?= e($sk['skill_name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="attachment">Optional Specification File (PDF, DOCX, TXT, PNG, JPG &middot; max 5MB)</label>
                    <input type="file" id="attachment" name="attachment" class="form-control">
                    <?php if (!empty($editingProject['attachment_path'])): ?>
                        <small class="text-muted">Current attachment: <a href="<?= e(base_url($editingProject['attachment_path'])) ?>" target="_blank" rel="noopener">View file</a></small>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary"><?= $editingProject ? 'Save Project Updates' : 'Publish AI Project' ?></button>
            </form>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
