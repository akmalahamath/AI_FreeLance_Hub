<?php
/**
 * Assignment Action Handler
 * Client: Accept proposal (creates Assignment in a transaction) and update assignment_status.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(role_dashboard_path(current_user_role()));
}

$role   = current_user_role();
$userId = current_user_id();
$action = trim($_POST['action'] ?? '');

$fallback = ($role === 'client') ? 'client/manage-assignments.php' : role_dashboard_path($role);
require_valid_csrf($fallback);

$validAssignStatuses = ['Active', 'In Review', 'Completed', 'Cancelled'];

try {
    if ($role === 'client' && $action === 'accept_proposal') {
        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        if ($proposalId <= 0) {
            set_flash('error', 'Invalid proposal selected.');
            redirect('client/proposals.php');
        }

        // Invoke transactional stored procedure sp_accept_proposal_and_assign
        // which locks the Project row first, prevents concurrent acceptance,
        // rejects competing pending proposals, and creates the Assignment.
        $call = $pdo->prepare("CALL sp_accept_proposal_and_assign(?, ?, @new_assignment_id)");
        $call->execute([$proposalId, $userId]);
        $call->closeCursor();

        set_flash('success', 'Proposal accepted and project assignment created!');
        redirect('client/manage-assignments.php');
    }

    if ($role === 'client' && $action === 'update_assignment_status') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $newStatus    = trim($_POST['assignment_status'] ?? '');

        if ($assignmentId <= 0 || !in_array($newStatus, $validAssignStatuses, true)) {
            set_flash('error', 'Invalid assignment status.');
            redirect('client/manage-assignments.php');
        }

        // Verify client ownership through Assignment -> Proposal -> Project
        $own = $pdo->prepare("
            SELECT a.assignment_id, a.assignment_status
            FROM Assignment a
            INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
            INNER JOIN Project p ON pr.project_id = p.project_id
            WHERE a.assignment_id = ? AND p.client_id = ?
        ");
        $own->execute([$assignmentId, $userId]);
        $existing = $own->fetch();
        if (!$existing) {
            set_flash('error', 'Unauthorized: assignment not found on your projects.');
            redirect('client/manage-assignments.php');
        }

        if ($existing['assignment_status'] === $newStatus) {
            set_flash('info', 'No changes applied to assignment.');
            redirect('client/manage-assignments.php');
        }

        $call = $pdo->prepare("CALL sp_update_assignment_status(?, ?)");
        $call->execute([$assignmentId, $newStatus]);
        $call->closeCursor();

        set_flash('success', 'Assignment status updated to "' . $newStatus . '".');
        redirect('client/manage-assignments.php');
    }

    if ($role === 'freelancer' && $action === 'submit_for_review') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE Assignment a
            INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
               SET a.assignment_status = 'In Review'
             WHERE a.assignment_id = ? AND pr.freelancer_id = ? AND a.assignment_status = 'Active'
        ");
        $stmt->execute([$assignmentId, $userId]);
        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Assignment marked as In Review for client verification.');
        } else {
            set_flash('error', 'Only Active assignments assigned to you can be submitted for review.');
        }
        redirect('freelancer/my-assignments.php');
    }

    set_flash('error', 'Unauthorized assignment action.');
    redirect($fallback);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Assignment action error: ' . $e->getMessage());
    set_flash('error', $e->errorInfo[2] ?? $e->getMessage());
    redirect($fallback);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Assignment action error: ' . $e->getMessage());
    set_flash('error', $e->getMessage());
    redirect($fallback);
}
