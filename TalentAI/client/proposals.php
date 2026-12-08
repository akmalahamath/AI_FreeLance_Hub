<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('client');

$clientId       = current_user_id();
$pageTitle      = 'Received Proposals – TalentAI';
$pageHeading    = 'Received Proposals';
$pageSubheading = 'Compare freelancer bids across your AI projects and accept a proposal to start an assignment.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

$stmt = $pdo->prepare("
    SELECT v.*, fn_freelancer_avg_rating(v.freelancer_id) AS avg_rating
    FROM vw_freelancer_proposal_summary v
    WHERE v.client_id = ?
    ORDER BY FIELD(v.proposal_status, 'Pending', 'Accepted', 'Rejected', 'Withdrawn'), v.proposal_id DESC
");
$stmt->execute([$clientId]);
$proposals = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">All Incoming Proposals (<?= count($proposals) ?>)</h2>
        <input type="search" id="tableQuickSearch" class="form-control" style="max-width:260px;" placeholder="Filter proposals...">
    </div>

    <?php if (empty($proposals)): ?>
        <div class="empty-state">No proposals received yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table filterable-table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Freelancer</th>
                        <th>Bid</th>
                        <th>Pitch</th>
                        <th>Status</th>
                        <th>Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proposals as $pr): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('client/project-details.php?id=' . (int)$pr['project_id'])) ?>">
                                    <strong><?= e($pr['project_title']) ?></strong>
                                </a>
                            </td>
                            <td>
                                <strong><?= e($pr['freelancer_name']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;">
                                    <?= e($pr['freelancer_country']) ?> &middot; <?= $pr['avg_rating'] > 0 ? number_format((float)$pr['avg_rating'], 1) . '★' : 'New' ?>
                                </div>
                            </td>
                            <td><strong><?= e(format_money($pr['proposed_amount'])) ?></strong></td>
                            <td style="max-width:300px;"><?= e(mb_strimwidth($pr['proposal_description'], 0, 110, '...')) ?></td>
                            <td><span class="badge <?= e(status_badge_class($pr['proposal_status'])) ?>"><?= e($pr['proposal_status']) ?></span></td>
                            <td>
                                <?php if ($pr['proposal_status'] === 'Pending'): ?>
                                    <div class="table-actions">
                                        <form method="POST" action="<?= e(url('actions/assignment_action.php')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="accept_proposal">
                                            <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm" data-confirm="Accept this proposal and create an assignment?">Accept</button>
                                        </form>
                                        <form method="POST" action="<?= e(url('actions/proposal_action.php')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject_proposal">
                                            <input type="hidden" name="proposal_id" value="<?= (int)$pr['proposal_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Reject this proposal?">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= e(url('client/project-details.php?id=' . (int)$pr['project_id'])) ?>" class="btn btn-outline-dark btn-sm">Inspect</a>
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
