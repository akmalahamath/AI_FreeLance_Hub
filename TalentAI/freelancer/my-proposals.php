<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'My Proposals – TalentAI';
$pageHeading    = 'My Submitted Proposals';
$pageSubheading = 'Track the status of all proposals you have submitted across TalentAI projects.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("
    SELECT * FROM vw_freelancer_proposal_summary
    WHERE freelancer_id = ?
    ORDER BY proposal_id DESC
");
$stmt->execute([$freelancerId]);
$proposals = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Proposals (<?= count($proposals) ?>)</h2>
        <a href="<?= e(url('freelancer/browse-projects.php')) ?>" class="btn btn-primary btn-sm">Browse More Projects</a>
    </div>

    <?php if (empty($proposals)): ?>
        <div class="empty-state">You have not submitted any proposals yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Project</th>
                        <th>Client</th>
                        <th>Proposed Bid</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proposals as $pr): ?>
                        <tr>
                            <td>#<?= (int)$pr['proposal_id'] ?></td>
                            <td>
                                <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$pr['project_id'])) ?>">
                                    <strong><?= e($pr['project_title']) ?></strong>
                                </a>
                                <div class="text-muted" style="font-size:0.8rem;"><?= e(mb_strimwidth($pr['proposal_description'], 0, 80, '...')) ?></div>
                            </td>
                            <td><?= e($pr['organisation_name']) ?></td>
                            <td><strong><?= e(format_money($pr['proposed_amount'])) ?></strong></td>
                            <td><span class="badge <?= e(status_badge_class($pr['proposal_status'])) ?>"><?= e($pr['proposal_status']) ?></span></td>
                            <td>
                                <?php if ($pr['proposal_status'] === 'Pending'): ?>
                                    <form method="POST" action="<?= e(url('actions/proposal_action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="withdraw_proposal">
                                        <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Withdraw this proposal?">Withdraw</button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= e(url('freelancer/project-details.php?id=' . (int)$pr['project_id'])) ?>" class="btn btn-outline-dark btn-sm">View</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
