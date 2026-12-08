<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role('freelancer');

$freelancerId   = current_user_id();
$pageTitle      = 'Reviews – TalentAI';
$pageHeading    = 'Project Reviews';
$pageSubheading = 'Read feedback from clients and submit reviews for clients on your assigned projects.';
$isDashboard    = true;
$extraCss       = ['dashboard.css'];
$extraJs        = ['dashboard.js'];

// Assignments belonging to this freelancer where freelancer hasn't reviewed yet
$eligibleStmt = $pdo->prepare("
    SELECT a.assignment_id, p.project_id, p.project_title, c.organisation_name
    FROM Assignment a
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Client c ON p.client_id = c.client_id
    WHERE pr.freelancer_id = ?
      AND a.assignment_status <> 'Cancelled'
      AND NOT EXISTS (
          SELECT 1 FROM Review r
          WHERE r.assignment_id = a.assignment_id
            AND r.reviewer_type = 'Freelancer'
      )
    ORDER BY a.assignment_id DESC
");
$eligibleStmt->execute([$freelancerId]);
$eligibleAssignments = $eligibleStmt->fetchAll();

// All reviews involving this freelancer
$revStmt = $pdo->prepare("
    SELECT * FROM vw_review_details
    WHERE freelancer_id = ?
    ORDER BY review_id DESC
");
$revStmt->execute([$freelancerId]);
$reviews = $revStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="grid-2">
    <div class="form-card">
        <h2 class="panel-title mb-2">Review a Client</h2>
        <?php if (empty($eligibleAssignments)): ?>
            <div class="empty-state">You have reviewed all your assigned projects, or have no active/completed assignments yet.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(url('actions/review_action.php')) ?>" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_review">

                <div class="form-group">
                    <label class="form-label" for="assignmentId">Assigned Project <span class="required">*</span></label>
                    <select id="assignmentId" name="assignment_id" class="form-control" data-label="Assignment" required>
                        <option value="">-- Select Assignment --</option>
                        <?php foreach ($eligibleAssignments as $ea): ?>
                            <option value="<?= (int)$ea['assignment_id'] ?>"><?= e($ea['project_title'] . ' (' . $ea['organisation_name'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rating">Rating (1 to 5) <span class="required">*</span></label>
                    <select id="rating" name="rating" class="form-control" required>
                        <option value="5">5 - Outstanding</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="comment">Review Comment <span class="required">*</span></label>
                    <textarea id="comment" name="comment" class="form-control" data-label="Comment" minlength="5" placeholder="Share your collaboration experience with this client..." required></textarea>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-primary">Publish Review</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Review History (<?= count($reviews) ?>)</h2>
        </div>
        <?php if (empty($reviews)): ?>
            <div class="empty-state">No reviews recorded yet.</div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($reviews as $rev): ?>
                    <div style="padding:14px;border:1px solid var(--slate-200);border-radius:8px;">
                        <div class="flex-between mb-1">
                            <span class="badge <?= $rev['reviewer_type'] === 'Client' ? 'badge-success' : 'badge-info' ?>">
                                <?= $rev['reviewer_type'] === 'Client' ? 'Received from Client' : 'Written by You' ?>
                            </span>
                            <?= render_stars($rev['rating']) ?>
                        </div>
                        <strong><?= e($rev['project_title']) ?></strong>
                        <span class="text-muted" style="font-size:0.84rem;"> &middot; <?= e($rev['organisation_name']) ?></span>
                        <p class="mt-1" style="font-size:0.9rem;"><?= e($rev['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
