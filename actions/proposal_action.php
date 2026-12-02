<?php
/**
 * NexAI Proposal Submission & Review Handler (POST only)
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

if ($action === 'submit_proposal') {
    require_role('FREELANCER');

    $projectId     = (int) ($_POST['project_id'] ?? 0);
    $amount        = $_POST['proposed_amount'] ?? '';
    $estimatedDays = (int) ($_POST['estimated_days'] ?? 0);
    $description   = trim($_POST['proposal_description'] ?? '');

    if ($projectId <= 0 || !is_numeric($amount) || (float) $amount <= 0 || $estimatedDays <= 0 || $description === '') {
        set_flash('danger', 'Please enter a valid proposed amount, timeline, and proposal description.');
        redirect('freelancer/projects.php?project_id=' . $projectId);
    }

    $projStmt = $pdo->prepare("SELECT project_status FROM Project WHERE project_id = ?");
    $projStmt->execute([$projectId]);
    $status = $projStmt->fetchColumn();

    if ($status !== 'OPEN') {
        set_flash('warning', 'This project is no longer open for new proposals.');
        redirect('freelancer/projects.php');
    }

    $dupStmt = $pdo->prepare("SELECT proposal_id FROM Proposal WHERE project_id = ? AND freelancer_id = ?");
    $dupStmt->execute([$projectId, $user['id']]);
    if ($dupStmt->fetch()) {
        set_flash('warning', 'You have already submitted a proposal for this project.');
        redirect('freelancer/proposals.php');
    }

    $ins = $pdo->prepare("
        INSERT INTO Proposal (project_id, freelancer_id, proposed_amount, estimated_days, proposal_description, proposal_status)
        VALUES (?, ?, ?, ?, ?, 'PENDING')
    ");
    $ins->execute([$projectId, $user['id'], (float) $amount, $estimatedDays, $description]);
    set_flash('success', 'Proposal submitted! You can track its status below.');
    redirect('freelancer/proposals.php');
}

if ($action === 'withdraw_proposal') {
    require_role('FREELANCER');
    $proposalId = (int) ($_POST['proposal_id'] ?? 0);

    $stmt = $pdo->prepare("
        UPDATE Proposal
           SET proposal_status = 'WITHDRAWN'
         WHERE proposal_id = ? AND freelancer_id = ? AND proposal_status = 'PENDING'
    ");
    $stmt->execute([$proposalId, $user['id']]);
    if ($stmt->rowCount() > 0) {
        set_flash('info', 'Proposal withdrawn.');
    } else {
        set_flash('warning', 'Only your own pending proposals can be withdrawn.');
    }
    redirect('freelancer/proposals.php');
}

if ($action === 'accept_proposal') {
    require_role('CLIENT');
    $proposalId = (int) ($_POST['proposal_id'] ?? 0);

    // Verify client owns the project
    $chk = $pdo->prepare("
        SELECT pr.project_id, pr.client_id
          FROM Proposal p
          JOIN Project pr ON p.project_id = pr.project_id
         WHERE p.proposal_id = ? AND pr.client_id = ?
    ");
    $chk->execute([$proposalId, $user['id']]);
    $row = $chk->fetch();

    if (!$row) {
        set_flash('danger', 'Unauthorized: you can only accept proposals on your own projects.');
        redirect('client/proposals.php');
    }

    try {
        // Executes Stored Procedure + trg_after_assignment_insert trigger
        $call = $pdo->prepare("CALL sp_create_assignment_from_proposal(?)");
        $call->execute([$proposalId]);
        $call->closeCursor();
        set_flash('success', 'Proposal accepted! Freelancer assignment created and competing pending proposals were closed.');
    } catch (PDOException $e) {
        set_flash('danger', 'Could not accept proposal: ' . $e->getMessage());
    }
    redirect('client/proposals.php?project_id=' . (int) $row['project_id']);
}

if ($action === 'reject_proposal') {
    require_role('CLIENT');
    $proposalId = (int) ($_POST['proposal_id'] ?? 0);

    $stmt = $pdo->prepare("
        UPDATE Proposal p
        JOIN Project pr ON p.project_id = pr.project_id
           SET p.proposal_status = 'REJECTED'
         WHERE p.proposal_id = ? AND pr.client_id = ? AND p.proposal_status = 'PENDING'
    ");
    $stmt->execute([$proposalId, $user['id']]);
    set_flash($stmt->rowCount() > 0 ? 'info' : 'warning', $stmt->rowCount() > 0 ? 'Proposal rejected.' : 'Proposal could not be rejected.');
    redirect('client/proposals.php');
}

set_flash('danger', 'Unknown proposal action.');
redirect(dashboard_path_for_role($user['role']));
