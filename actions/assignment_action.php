<?php
/**
 * NexAI Assignment Progress & Completion Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect(dashboard_path_for_role(current_role()));
}

$pdo    = get_db_connection();
$user   = current_user();
$action = $_POST['action'] ?? '';

if ($action === 'update_progress') {
    require_role('FREELANCER');

    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
    $progress     = max(0, min(100, (int) ($_POST['progress_percent'] ?? 0)));
    $status       = strtoupper(trim($_POST['assignment_status'] ?? 'IN_PROGRESS'));
    $notes        = trim($_POST['milestone_notes'] ?? '');

    if (!in_array($status, ['ASSIGNED', 'IN_PROGRESS', 'SUBMITTED'], true)) {
        $status = 'IN_PROGRESS';
    }

    $stmt = $pdo->prepare("
        UPDATE Assignment a
        JOIN Proposal p ON a.proposal_id = p.proposal_id
           SET a.progress_percent = ?,
               a.assignment_status = ?,
               a.milestone_notes = ?
         WHERE a.assignment_id = ?
           AND p.freelancer_id = ?
           AND a.assignment_status NOT IN ('COMPLETED','CANCELLED')
    ");
    $stmt->execute([$progress, $status, $notes, $assignmentId, $user['id']]);
    set_flash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Assignment progress updated.' : 'Assignment could not be updated.');
    redirect('freelancer/proposals.php');
}

if ($action === 'complete_assignment') {
    require_role('CLIENT');
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);

    $chk = $pdo->prepare("
        SELECT a.assignment_id
          FROM Assignment a
          JOIN Project pr ON a.project_id = pr.project_id
         WHERE a.assignment_id = ?
           AND pr.client_id = ?
           AND a.assignment_status IN ('ASSIGNED','IN_PROGRESS','SUBMITTED')
    ");
    $chk->execute([$assignmentId, $user['id']]);
    if (!$chk->fetchColumn()) {
        set_flash('warning', 'Assignment could not be completed or unauthorized.');
        redirect('client/projects.php');
    }

    $stmt = $pdo->prepare("
        UPDATE Assignment
           SET assignment_status = 'COMPLETED',
               progress_percent = 100,
               completed_date = NOW()
         WHERE assignment_id = ?
    ");
    $stmt->execute([$assignmentId]);
    set_flash('success', 'Assignment marked COMPLETED (project automatically marked completed).');
    redirect('client/projects.php');
}

if ($action === 'cancel_assignment') {
    require_role('CLIENT');
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);

    $chk = $pdo->prepare("
        SELECT a.assignment_id
          FROM Assignment a
          JOIN Project pr ON a.project_id = pr.project_id
         WHERE a.assignment_id = ?
           AND pr.client_id = ?
           AND a.assignment_status IN ('ASSIGNED','IN_PROGRESS')
    ");
    $chk->execute([$assignmentId, $user['id']]);
    if (!$chk->fetchColumn()) {
        set_flash('warning', 'Assignment could not be cancelled or unauthorized.');
        redirect('client/projects.php');
    }

    $stmt = $pdo->prepare("
        UPDATE Assignment
           SET assignment_status = 'CANCELLED'
         WHERE assignment_id = ?
    ");
    $stmt->execute([$assignmentId]);
    set_flash('info', 'Assignment cancelled and project reopened.');
    redirect('client/projects.php');
}

set_flash('danger', 'Unknown assignment action.');
redirect(dashboard_path_for_role($user['role']));
