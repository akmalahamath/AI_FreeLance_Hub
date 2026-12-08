<?php
/**
 * Proposal Action Handler
 * Freelancer: submit or withdraw proposal.
 * Client: reject proposal on own project.
 * Admin: update status or delete proposal.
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

$fallback = role_dashboard_path($role);
if ($role === 'freelancer') $fallback = 'freelancer/my-proposals.php';
if ($role === 'client')     $fallback = 'client/proposals.php';
if ($role === 'admin')      $fallback = 'admin/manage-proposals.php';

require_valid_csrf($fallback);

try {
    if ($role === 'freelancer' && $action === 'submit_proposal') {
        $projectId   = (int)($_POST['project_id'] ?? 0);
        $amount      = (float)($_POST['proposed_amount'] ?? 0);
        $description = trim($_POST['proposal_description'] ?? '');

        if ($projectId <= 0 || $amount <= 0 || strlen($description) < 15) {
            set_flash('error', 'Please enter a valid proposed amount (> 0) and a proposal description of at least 15 characters.');
            redirect('freelancer/submit-proposal.php?project_id=' . $projectId);
        }

        // Ensure project exists and is Open
        $pStmt = $pdo->prepare("SELECT project_id, project_status FROM Project WHERE project_id = ?");
        $pStmt->execute([$projectId]);
        $project = $pStmt->fetch();
        if (!$project || $project['project_status'] !== 'Open') {
            set_flash('error', 'Proposals can only be submitted to Open projects.');
            redirect('freelancer/browse-projects.php');
        }

        // Prevent duplicate proposal for (project_id, freelancer_id)
        $dupStmt = $pdo->prepare("SELECT proposal_id FROM Proposal WHERE project_id = ? AND freelancer_id = ?");
        $dupStmt->execute([$projectId, $userId]);
        if ($dupStmt->fetch()) {
            set_flash('warning', 'You have already submitted a proposal for this project.');
            redirect('freelancer/my-proposals.php');
        }

        $ins = $pdo->prepare("
            INSERT INTO Proposal (project_id, freelancer_id, proposed_amount, proposal_description, proposal_status)
            VALUES (?, ?, ?, ?, 'Pending')
        ");
        $ins->execute([$projectId, $userId, round($amount, 2), $description]);

        set_flash('success', 'Your proposal has been submitted successfully!');
        redirect('freelancer/my-proposals.php');
    }

    if ($role === 'freelancer' && $action === 'withdraw_proposal') {
        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        $upd = $pdo->prepare("
            UPDATE Proposal
               SET proposal_status = 'Withdrawn'
             WHERE proposal_id = ? AND freelancer_id = ? AND proposal_status = 'Pending'
        ");
        $upd->execute([$proposalId, $userId]);
        if ($upd->rowCount() > 0) {
            set_flash('info', 'Proposal withdrawn.');
        } else {
            set_flash('error', 'Only pending proposals belonging to you can be withdrawn.');
        }
        redirect('freelancer/my-proposals.php');
    }

    if ($role === 'client' && $action === 'reject_proposal') {
        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE Proposal pr
            INNER JOIN Project p ON pr.project_id = p.project_id
               SET pr.proposal_status = 'Rejected'
             WHERE pr.proposal_id = ? AND p.client_id = ? AND pr.proposal_status = 'Pending'
        ");
        $stmt->execute([$proposalId, $userId]);
        if ($stmt->rowCount() > 0) {
            set_flash('info', 'Proposal marked as rejected.');
        } else {
            set_flash('error', 'Unable to reject proposal (must be pending and on your project).');
        }
        redirect('client/proposals.php');
    }

    if ($role === 'admin' && $action === 'admin_delete_proposal') {
        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Proposal WHERE proposal_id = ?");
        $stmt->execute([$proposalId]);
        set_flash('success', 'Proposal removed.');
        redirect('admin/manage-proposals.php');
    }

    set_flash('error', 'Unauthorized proposal action.');
    redirect($fallback);
} catch (PDOException $e) {
    error_log('Proposal action error: ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        set_flash('error', 'Cannot delete or duplicate this proposal because it already exists or has an associated assignment.');
    } else {
        set_flash('error', 'Database error processing proposal.');
    }
    redirect($fallback);
}
