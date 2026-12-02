<?php
/**
 * NexAI Freelancer Submitted Proposals & Active Assignments Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');
$pdo = get_db_connection();
$freelancerId = current_user()['id'];

// All submitted proposals
$propStmt = $pdo->prepare("
    SELECT p.*, pr.project_title, pr.budget, pr.deadline, pr.project_status, c.organisation_name
      FROM Proposal p
      JOIN Project pr ON p.project_id = pr.project_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE p.freelancer_id = ?
     ORDER BY p.submitted_at DESC
");
$propStmt->execute([$freelancerId]);
$proposals = $propStmt->fetchAll();

// All assignments for this freelancer
$assignStmt = $pdo->prepare("
    SELECT a.*, pr.project_title, pr.deadline, pr.project_status,
           c.organisation_name, c.contact_name, prop.proposed_amount,
           fn_total_assignment_payments(a.assignment_id) AS total_paid
      FROM Assignment a
      JOIN Proposal prop ON a.proposal_id = prop.proposal_id
      JOIN Project pr ON a.project_id = pr.project_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE prop.freelancer_id = ?
     ORDER BY a.assigned_date DESC
");
$assignStmt->execute([$freelancerId]);
$assignments = $assignStmt->fetchAll();

$pageTitle = 'Proposals & Assigned Projects';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>My Proposals &amp; Assigned Projects</h1>
                <p>Track proposal decisions and update milestone progress on active AI assignments.</p>
            </div>
            <a href="<?= e(base_url('freelancer/projects.php')) ?>" class="btn btn-primary btn-sm">Find More Projects</a>
        </div>

        <!-- Assigned Projects & Progress Tracking -->
        <div class="card mb-3">
            <div class="card-header">
                <h2 class="card-title">Assigned AI Projects</h2>
                <span class="badge badge-primary"><?= count($assignments) ?> total</span>
            </div>
            <?php if (empty($assignments)): ?>
                <p class="text-muted text-small" style="margin:0;">No assignments yet. Accepted proposals automatically create an assignment here.</p>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:1rem;">
                    <?php foreach ($assignments as $as): ?>
                        <div style="padding:1rem; border:1px solid var(--border); border-radius:10px; background:var(--surface-bg);">
                            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                                <div>
                                    <strong><?= e($as['project_title']) ?></strong>
                                    <div class="text-muted text-small">
                                        Client: <?= e($as['organisation_name']) ?> &middot; Agreed: <?= e(format_currency($as['proposed_amount'])) ?>
                                        &middot; Paid: <?= e(format_currency($as['total_paid'])) ?> &middot; Due <?= e(format_date($as['deadline'])) ?>
                                    </div>
                                </div>
                                <?= status_badge($as['assignment_status']) ?>
                            </div>

                            <div class="progress-track mb-1">
                                <div class="progress-fill" style="width:<?= (int) $as['progress_percent'] ?>%;"></div>
                            </div>

                            <?php if (!in_array($as['assignment_status'], ['COMPLETED', 'CANCELLED'], true)): ?>
                                <form action="<?= e(base_url('actions/assignment_action.php')) ?>" method="POST" style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:flex-end; margin-top:0.75rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_progress">
                                    <input type="hidden" name="assignment_id" value="<?= (int) $as['assignment_id'] ?>">
                                    <div style="width:110px;">
                                        <label class="form-label">Progress %</label>
                                        <input type="number" name="progress_percent" class="form-control" min="0" max="100" value="<?= (int) $as['progress_percent'] ?>">
                                    </div>
                                    <div style="width:160px;">
                                        <label class="form-label">Stage</label>
                                        <select name="assignment_status" class="form-select">
                                            <?php foreach (['ASSIGNED', 'IN_PROGRESS', 'SUBMITTED'] as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $as['assignment_status'] === $st ? 'selected' : '' ?>><?= e(ucwords(strtolower(str_replace('_', ' ', $st)))) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div style="flex:1 1 220px;">
                                        <label class="form-label">Milestone Notes</label>
                                        <input type="text" name="milestone_notes" class="form-control" value="<?= e($as['milestone_notes']) ?>" placeholder="Latest delivery update...">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Update Progress</button>
                                </form>
                            <?php else: ?>
                                <div class="text-small text-muted mt-1">Final Notes: <?= e($as['milestone_notes'] ?: 'Completed') ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Submitted Proposals Table -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Submitted Proposals</h2>
                <input type="search" class="form-control" style="max-width:240px;" placeholder="Filter proposals..." data-live-filter=".proposal-row">
            </div>
            <?php if (empty($proposals)): ?>
                <p class="text-muted text-small" style="margin:0;">You have not submitted any proposals yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Client</th>
                                <th>Your Bid</th>
                                <th>Timeline</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($proposals as $pr): ?>
                            <tr class="proposal-row">
                                <td>
                                    <strong><?= e($pr['project_title']) ?></strong>
                                    <div class="text-muted text-small"><?= e(mb_strimwidth($pr['proposal_description'], 0, 80, '...')) ?></div>
                                </td>
                                <td><?= e($pr['organisation_name']) ?></td>
                                <td><strong><?= e(format_currency($pr['proposed_amount'])) ?></strong></td>
                                <td><?= (int) $pr['estimated_days'] ?> days</td>
                                <td><?= status_badge($pr['proposal_status']) ?></td>
                                <td class="text-small text-muted"><?= e(format_date($pr['submitted_at'])) ?></td>
                                <td>
                                    <?php if ($pr['proposal_status'] === 'PENDING'): ?>
                                        <form action="<?= e(base_url('actions/proposal_action.php')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="withdraw_proposal">
                                            <input type="hidden" name="proposal_id" value="<?= (int) $pr['proposal_id'] ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Withdraw this pending proposal?">Withdraw</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted text-small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
