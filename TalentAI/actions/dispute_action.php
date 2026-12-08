<?php
/**
 * Dispute Action Handler
 * Allows project clients / assigned freelancers to raise disputes and admins to resolve them.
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

$projectId = (int)($_POST['project_id'] ?? 0);
$fallback  = role_dashboard_path($role);
if ($role === 'admin') {
    $fallback = 'admin/manage-disputes.php';
} elseif ($role === 'client' && $projectId > 0) {
    $fallback = 'client/project-details.php?id=' . $projectId;
} elseif ($role === 'freelancer' && $projectId > 0) {
    $fallback = 'freelancer/project-details.php?id=' . $projectId;
}

require_valid_csrf($fallback);

try {
    if ($action === 'create' && ($role === 'client' || $role === 'freelancer')) {
        $subject     = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($projectId <= 0 || mb_strlen($subject) < 3 || mb_strlen($subject) > 150 || mb_strlen($description) < 5) {
            set_flash('error', 'Please enter a dispute subject (3-150 characters) and a description of at least 5 characters.');
            redirect($fallback);
        }

        if ($role === 'client') {
            $projStmt = $pdo->prepare("SELECT project_id, client_id FROM Project WHERE project_id = ? AND client_id = ?");
            $projStmt->execute([$projectId, $userId]);
            $proj = $projStmt->fetch();

            if (!$proj) {
                set_flash('error', 'Unauthorized: you do not own this project.');
                redirect('client/my-projects.php');
            }

            $freelancerId = (int)($_POST['freelancer_id'] ?? 0);
            if ($freelancerId > 0) {
                $checkStmt = $pdo->prepare("
                    SELECT pr.freelancer_id
                    FROM Proposal pr
                    LEFT JOIN Assignment a ON pr.proposal_id = a.proposal_id
                    WHERE pr.project_id = ? AND pr.freelancer_id = ?
                      AND (a.assignment_id IS NULL OR a.assignment_status <> 'Cancelled')
                    LIMIT 1
                ");
                $checkStmt->execute([$projectId, $freelancerId]);
                $matchedFreelancer = (int)$checkStmt->fetchColumn();
            } else {
                $checkStmt = $pdo->prepare("
                    SELECT pr.freelancer_id
                    FROM Assignment a
                    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
                    WHERE pr.project_id = ? AND a.assignment_status <> 'Cancelled'
                    LIMIT 1
                ");
                $checkStmt->execute([$projectId]);
                $matchedFreelancer = (int)$checkStmt->fetchColumn();
            }

            if ($matchedFreelancer <= 0) {
                set_flash('error', 'No eligible freelancer found on this project to raise a dispute against.');
                redirect($fallback);
            }

            $ins = $pdo->prepare("
                INSERT INTO Dispute (project_id, client_id, freelancer_id, raised_by, subject, description)
                VALUES (?, ?, ?, 'Client', ?, ?)
            ");
            $ins->execute([$projectId, $userId, $matchedFreelancer, $subject, $description]);

            set_flash('success', 'Dispute submitted. A platform administrator will review it shortly.');
            redirect($fallback);
        }

        if ($role === 'freelancer') {
            $assignStmt = $pdo->prepare("
                SELECT p.project_id, p.client_id
                FROM Assignment a
                INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
                INNER JOIN Project p ON pr.project_id = p.project_id
                WHERE p.project_id = ?
                  AND pr.freelancer_id = ?
                  AND a.assignment_status <> 'Cancelled'
                LIMIT 1
            ");
            $assignStmt->execute([$projectId, $userId]);
            $match = $assignStmt->fetch();

            if (!$match) {
                set_flash('error', 'Unauthorized: only a freelancer with a non-cancelled assignment can raise a dispute on this project.');
                redirect($fallback);
            }

            $ins = $pdo->prepare("
                INSERT INTO Dispute (project_id, client_id, freelancer_id, raised_by, subject, description)
                VALUES (?, ?, ?, 'Freelancer', ?, ?)
            ");
            $ins->execute([$projectId, (int)$match['client_id'], $userId, $subject, $description]);

            set_flash('success', 'Dispute submitted. A platform administrator will review it shortly.');
            redirect($fallback);
        }
    }

    if ($action === 'admin_update_dispute') {
        require_role('admin');

        $disputeId      = (int)($_POST['dispute_id'] ?? 0);
        $status         = trim($_POST['dispute_status'] ?? '');
        $resolutionNote = trim($_POST['resolution_note'] ?? '');
        $assignSelf     = !empty($_POST['assign_self']);
        $hasAdminField  = array_key_exists('assigned_admin_id', $_POST);
        $assignedRaw    = trim($_POST['assigned_admin_id'] ?? '');

        if ($disputeId <= 0 || !in_array($status, ['Open', 'Under Review', 'Resolved', 'Dismissed'], true)) {
            set_flash('error', 'Invalid dispute ID or status.');
            redirect('admin/manage-disputes.php');
        }

        $isClosed = in_array($status, ['Resolved', 'Dismissed'], true);
        if ($isClosed && mb_strlen($resolutionNote) < 3) {
            set_flash('error', 'Please enter a resolution note (at least 3 characters) when resolving or dismissing a dispute.');
            redirect('admin/manage-disputes.php');
        }

        $noteVal = ($resolutionNote !== '') ? $resolutionNote : null;

        // Determine target admin_id: supports assigning self, another admin, or unassigning
        $targetAdminId = null;
        $updateAdmin   = false;

        if ($assignSelf) {
            $targetAdminId = $userId;
            $updateAdmin   = true;
        } elseif ($hasAdminField) {
            $updateAdmin = true;
            if ($assignedRaw !== '') {
                $candidateAdminId = (int)$assignedRaw;
                $admChk = $pdo->prepare("SELECT admin_id FROM Admin WHERE admin_id = ?");
                $admChk->execute([$candidateAdminId]);
                if (!$admChk->fetch()) {
                    set_flash('error', 'Selected administrator does not exist.');
                    redirect('admin/manage-disputes.php');
                }
                $targetAdminId = $candidateAdminId;
            }
        }

        if ($updateAdmin) {
            $stmt = $pdo->prepare("
                UPDATE Dispute
                   SET dispute_status = ?,
                       admin_id = ?,
                       resolution_note = ?,
                       resolved_at = " . ($isClosed ? 'NOW()' : 'NULL') . "
                 WHERE dispute_id = ?
            ");
            $stmt->execute([$status, $targetAdminId, $noteVal, $disputeId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE Dispute
                   SET dispute_status = ?,
                       resolution_note = ?,
                       resolved_at = " . ($isClosed ? 'NOW()' : 'NULL') . "
                 WHERE dispute_id = ?
            ");
            $stmt->execute([$status, $noteVal, $disputeId]);
        }

        set_flash('success', 'Dispute #' . $disputeId . ' updated.');
        redirect('admin/manage-disputes.php');
    }

    set_flash('error', 'Unauthorized dispute action.');
    redirect($fallback);
} catch (PDOException $e) {
    error_log('Dispute action error: ' . $e->getMessage());
    set_flash('error', 'Unable to process dispute: ' . ($e->errorInfo[2] ?? $e->getMessage()));
    redirect($fallback);
}
