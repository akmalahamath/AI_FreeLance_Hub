<?php
/**
 * NexAI Admin AI Services Catalogue Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');
$pdo = get_db_connection();

$editId = (int) ($_GET['edit'] ?? 0);
$editingService = null;
if ($editId > 0) {
    $st = $pdo->prepare("SELECT * FROM Service WHERE service_id = ?");
    $st->execute([$editId]);
    $editingService = $st->fetch();
}

$services = $pdo->query("
    SELECT sv.*, a.full_name AS admin_name,
           (SELECT COUNT(*) FROM FreelancerService fsv WHERE fsv.service_id = sv.service_id) AS freelancer_count,
           (SELECT COUNT(*) FROM Project pr WHERE pr.service_id = sv.service_id) AS project_count
      FROM Service sv
      JOIN Admin a ON sv.admin_id = a.admin_id
     ORDER BY sv.service_category, sv.service_name
")->fetchAll();

$serviceCategories = [
    'Machine Learning', 'Deep Learning', 'Natural Language Processing',
    'Computer Vision', 'Generative AI', 'Data Analytics', 'AI Automation', 'AI Consulting'
];

$pageTitle = 'Manage AI Services';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>AI Services Catalogue</h1>
                <p>Manage service lines that organize client projects and freelancer service packages.</p>
            </div>
        </div>

        <div class="grid-2" style="grid-template-columns: 0.85fr 1.15fr; align-items:start;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><?= $editingService ? 'Edit AI Service' : 'Add New AI Service' ?></h2>
                    <?php if ($editingService): ?>
                        <a href="<?= e(base_url('admin/services.php')) ?>" class="btn btn-ghost btn-sm">Cancel</a>
                    <?php endif; ?>
                </div>
                <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editingService ? 'update_service' : 'create_service' ?>">
                    <?php if ($editingService): ?>
                        <input type="hidden" name="service_id" value="<?= (int) $editingService['service_id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label" for="service_name">Service Name</label>
                        <input type="text" id="service_name" name="service_name" class="form-control" required
                               value="<?= e($editingService['service_name'] ?? '') ?>" placeholder="e.g. Autonomous AI Agent Orchestration">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="service_category">Service Category</label>
                        <select id="service_category" name="service_category" class="form-select">
                            <?php foreach ($serviceCategories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($editingService['service_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" class="form-textarea" rows="3" required placeholder="Describe deliverables and business value..."><?= e($editingService['description'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= $editingService ? 'Update Service' : 'Add AI Service' ?></button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Registered Services (<?= count($services) ?>)</h2>
                    <input type="search" class="form-control" style="max-width:210px;" placeholder="Filter services..." data-live-filter=".service-row">
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Service</th><th>Category</th><th>Usage</th><th>Managed By</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($services as $sv): ?>
                            <tr class="service-row">
                                <td><strong><?= e($sv['service_name']) ?></strong><br><small class="text-muted"><?= e($sv['description']) ?></small></td>
                                <td><span class="badge badge-purple"><?= e($sv['service_category']) ?></span></td>
                                <td class="text-small"><?= (int) $sv['freelancer_count'] ?> talent &middot; <?= (int) $sv['project_count'] ?> projects</td>
                                <td class="text-small text-muted"><?= e($sv['admin_name']) ?></td>
                                <td style="display:flex; gap:0.35rem;">
                                    <a href="<?= e(base_url('admin/services.php?edit=' . (int) $sv['service_id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_service">
                                        <input type="hidden" name="service_id" value="<?= (int) $sv['service_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete service '<?= e($sv['service_name']) ?>'?">Del</button>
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
