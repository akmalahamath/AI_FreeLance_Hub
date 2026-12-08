<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My AI Services – TalentAI';
$pageHeading    = 'My AI Service Offerings';
$pageSubheading = 'Browse platform AI services and select the ones you provide via FreelancerService.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$allServices = $pdo->query("SELECT service_id, service_name, service_category, description FROM Service ORDER BY service_category, service_name")->fetchAll();
$mineStmt = $pdo->prepare("SELECT service_id FROM FreelancerService WHERE freelancer_id = ?");
$mineStmt->execute([$freelancerId]);
$myServiceIds = array_map('intval', $mineStmt->fetchAll(PDO::FETCH_COLUMN));

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Select AI Services You Offer</h2>
        <span class="badge badge-info"><?= count($myServiceIds) ?> active services</span>
    </div>

    <form method="POST" action="<?= e(url('actions/service_action.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_freelancer_services">

        <div class="grid-2 mb-3">
            <?php foreach ($allServices as $svc):
                $checked = in_array((int)$svc['service_id'], $myServiceIds, true);
            ?>
                <label class="chip-option" style="align-items:flex-start;padding:16px;">
                    <input type="checkbox" name="service_ids[]" value="<?= (int)$svc['service_id'] ?>" <?= $checked ? 'checked' : '' ?> style="margin-top:4px;">
                    <div>
                        <div class="flex-between" style="margin-bottom:4px;">
                            <strong><?= e($svc['service_name']) ?></strong>
                            <span class="badge badge-purple"><?= e($svc['service_category']) ?></span>
                        </div>
                        <div class="text-muted" style="font-size:0.84rem;"><?= e($svc['description']) ?></div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-primary">Save Selected Services</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
