<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$pageTitle      = 'Manage AI Services – TalentAI Admin';
$pageHeading    = 'Manage AI Services Catalog';
$pageSubheading = 'Create, update, or remove AI service categories offered on TalentAI.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$categories = ['Machine Learning', 'Deep Learning', 'Natural Language Processing', 'Computer Vision', 'Generative AI', 'Data Analytics'];

$services = $pdo->query("
    SELECT s.*, a.full_name AS admin_name,
           (SELECT COUNT(*) FROM Project p WHERE p.service_id = s.service_id) AS project_uses
    FROM Service s
    INNER JOIN Admin a ON s.admin_id = a.admin_id
    ORDER BY s.service_category, s.service_name
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="form-card mb-3">
    <h2 class="panel-title mb-2">Add New AI Service</h2>
    <form method="POST" action="<?= e(url('actions/service_action.php')) ?>" data-validate="true">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_service">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="serviceName">Service Name <span class="required">*</span></label>
                <input type="text" id="serviceName" name="service_name" class="form-control" data-label="Service Name" placeholder="e.g., Multimodal Agent Workflows" required>
                <div class="field-error"></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="serviceCategory">Category <span class="required">*</span></label>
                <select id="serviceCategory" name="service_category" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-width">
                <label class="form-label" for="serviceDesc">Description <span class="required">*</span></label>
                <textarea id="serviceDesc" name="description" class="form-control" data-label="Description" minlength="10" rows="2" required></textarea>
                <div class="field-error"></div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Create AI Service</button>
    </form>
</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">AI Services Catalog (<?= count($services) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Projects</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $sv): ?>
                    <tr>
                        <td>
                            <form method="POST" action="<?= e(url('actions/service_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_service">
                                <input type="hidden" name="service_id" value="<?= (int)$sv['service_id'] ?>">
                                <input type="text" name="service_name" class="form-control" style="width:180px;padding:6px 8px;font-size:0.84rem;" value="<?= e($sv['service_name']) ?>" required>
                        </td>
                        <td>
                                <select name="service_category" class="form-control" style="width:155px;padding:6px 8px;font-size:0.84rem;">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat) ?>" <?= $sv['service_category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                        </td>
                        <td>
                                <input type="text" name="description" class="form-control" style="width:260px;padding:6px 8px;font-size:0.84rem;" value="<?= e($sv['description']) ?>" required>
                        </td>
                        <td><?= (int)$sv['project_uses'] ?></td>
                        <td>
                            <div class="table-actions">
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                                <form method="POST" action="<?= e(url('actions/service_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_service">
                                    <input type="hidden" name="service_id" value="<?= (int)$sv['service_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete service <?= e($sv['service_name']) ?>?">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
