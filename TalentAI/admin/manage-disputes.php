<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('admin');

$adminId = current_user_id();

$pageTitle      = 'Manage Disputes – TalentAI Admin';
$pageHeading    = 'Manage Project Disputes';
$pageSubheading = 'Review client and freelancer disputes, assign yourself as handler, and record resolutions.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$disputes = $pdo->query("
    SELECT *
    FROM vw_dispute_details
    ORDER BY FIELD(dispute_status, 'Open', 'Under Review', 'Resolved', 'Dismissed'), dispute_id DESC
")->fetchAll();

$admins = $pdo->query("SELECT admin_id, full_name, admin_role FROM Admin ORDER BY full_name ASC")->fetchAll();

$disputeBadgeMap = [
    'Open'         => 'badge-danger',
    'Under Review' => 'badge-warning',
    'Resolved'     => 'badge-success',
    'Dismissed'    => 'badge-muted',
];

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">All Disputes (<?= count($disputes) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter disputes...">
    </div>

    <div class="table-responsive">
        <table class="data-table filterable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Participants</th>
                    <th>Raised By</th>
                    <th>Subject &amp; Details</th>
                    <th>Status &amp; Handler</th>
                    <th>Update Resolution</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($disputes as $dsp): ?>
                    <tr>
                        <td>#<?= (int)$dsp['dispute_id'] ?></td>
                        <td><strong><?= e($dsp['project_title']) ?></strong></td>
                        <td>
                            <div><?= e($dsp['organisation_name']) ?></div>
                            <div class="text-muted" style="font-size:0.8rem;"><?= e($dsp['freelancer_name']) ?></div>
                        </td>
                        <td><span class="badge badge-info"><?= e($dsp['raised_by']) ?></span></td>
                        <td style="max-width:260px;">
                            <strong><?= e($dsp['subject']) ?></strong>
                            <div class="text-muted" style="font-size:0.82rem;margin-top:4px;"><?= e($dsp['description']) ?></div>
                            <div class="text-muted" style="font-size:0.76rem;margin-top:4px;">Opened: <?= e(format_date($dsp['created_at'])) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= e($disputeBadgeMap[$dsp['dispute_status']] ?? 'badge-muted') ?>"><?= e($dsp['dispute_status']) ?></span>
                            <div class="text-muted" style="font-size:0.8rem;margin-top:4px;">
                                Handler: <?= $dsp['admin_name'] ? e($dsp['admin_name']) : 'Unassigned' ?>
                            </div>
                            <?php if (!empty($dsp['resolved_at'])): ?>
                                <div class="text-muted" style="font-size:0.76rem;">Closed: <?= e(format_date($dsp['resolved_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="<?= e(url('actions/dispute_action.php')) ?>" style="display:flex;flex-direction:column;gap:6px;min-width:220px;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="admin_update_dispute">
                                <input type="hidden" name="dispute_id" value="<?= (int)$dsp['dispute_id'] ?>">
                                <select name="dispute_status" class="form-control" style="padding:5px 8px;font-size:0.84rem;">
                                    <?php foreach (['Open', 'Under Review', 'Resolved', 'Dismissed'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $dsp['dispute_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="assigned_admin_id" class="form-control" style="padding:5px 8px;font-size:0.84rem;" aria-label="Assigned Admin">
                                    <option value="">-- Unassigned --</option>
                                    <?php foreach ($admins as $adm): ?>
                                        <option value="<?= (int)$adm['admin_id'] ?>" <?= (int)($dsp['admin_id'] ?? 0) === (int)$adm['admin_id'] ? 'selected' : '' ?>>
                                            <?= e($adm['full_name']) ?><?= (int)$adm['admin_id'] === $adminId ? ' (You)' : '' ?> &middot; <?= e($adm['admin_role']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="resolution_note" class="form-control" style="padding:5px 8px;font-size:0.84rem;" value="<?= e($dsp['resolution_note'] ?? '') ?>" placeholder="Resolution note (required if closing)...">
                                <button type="submit" class="btn btn-primary btn-sm">Save Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
