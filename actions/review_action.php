<?php
/**
 * NexAI Review Submission Handler (Client & Freelancer POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['CLIENT', 'FREELANCER']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect(dashboard_path_for_role(current_role()));
}

$pdo       = get_db_connection();
$user      = current_user();
$projectId = (int) ($_POST['project_id'] ?? 0);
$rating    = (int) ($_POST['rating'] ?? 0);
$comment   = trim($_POST['comment'] ?? '');

$backUrl = $user['role'] === 'CLIENT' ? 'client/projects.php' : 'freelancer/payments.php';

if ($projectId <= 0 || $rating < 1 || $rating > 5 || $comment === '') {
    set_flash('danger', 'Please provide a valid rating (1-5) and review comment.');
    redirect($backUrl);
}

// Verify completed project & matching assignment
$stmt = $pdo->prepare("
    SELECT pr.project_id, pr.client_id, pr.project_status, p.freelancer_id
      FROM Project pr
      JOIN Assignment a ON pr.project_id = a.project_id AND a.assignment_status = 'COMPLETED'
      JOIN Proposal p ON a.proposal_id = p.proposal_id
     WHERE pr.project_id = ?
     LIMIT 1
");
$stmt->execute([$projectId]);
$proj = $stmt->fetch();

if (!$proj || $proj['project_status'] !== 'COMPLETED') {
    set_flash('warning', 'Reviews can only be submitted after an assignment is completed.');
    redirect($backUrl);
}

$reviewerType       = $user['role'];
$reviewedClientId   = null;
$reviewedFreelancer = null;

if ($reviewerType === 'CLIENT') {
    if ((int) $proj['client_id'] !== $user['id']) {
        set_flash('danger', 'Unauthorized review target.');
        redirect($backUrl);
    }
    $reviewedFreelancer = (int) $proj['freelancer_id'];
} else {
    if ((int) $proj['freelancer_id'] !== $user['id']) {
        set_flash('danger', 'Unauthorized review target.');
        redirect($backUrl);
    }
    $reviewedClientId = (int) $proj['client_id'];
}

try {
    $ins = $pdo->prepare("
        INSERT INTO Review (project_id, client_id, freelancer_id, reviewer_type, reviewed_client_id, reviewed_freelancer_id, rating, comment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([
        $projectId,
        (int) $proj['client_id'],
        (int) $proj['freelancer_id'],
        $reviewerType,
        $reviewedClientId,
        $reviewedFreelancer,
        $rating,
        $comment,
    ]);
    set_flash('success', 'Thank you! Your verified review has been published.');
} catch (PDOException $e) {
    set_flash('warning', 'A review for this project from your account has already been submitted.');
}

redirect($backUrl);
