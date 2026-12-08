<?php
/**
 * Review Action Handler
 * Allows verified project participants (Client or assigned Freelancer) to submit reviews.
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
if ($role === 'client')     $fallback = 'client/reviews.php';
if ($role === 'freelancer') $fallback = 'freelancer/reviews.php';
if ($role === 'admin')      $fallback = 'admin/manage-reviews.php';

require_valid_csrf($fallback);

try {
    if (($role === 'client' || $role === 'freelancer') && $action === 'submit_review') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $projectId    = (int)($_POST['project_id'] ?? 0);
        $rating       = (int)($_POST['rating'] ?? 0);
        $comment      = trim($_POST['comment'] ?? '');

        if (($assignmentId <= 0 && $projectId <= 0) || $rating < 1 || $rating > 5 || strlen($comment) < 5) {
            set_flash('error', 'Please select an assignment, choose a rating (1-5), and write a comment of at least 5 characters.');
            redirect($fallback);
        }

        // Look up the assignment & verified client/freelancer participants via Assignment -> Proposal -> Project
        if ($assignmentId > 0) {
            $stmt = $pdo->prepare("
                SELECT a.assignment_id, p.project_id, p.client_id, pr.freelancer_id, a.assignment_status
                FROM Assignment a
                INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
                INNER JOIN Project p ON pr.project_id = p.project_id
                WHERE a.assignment_id = ?
                  AND a.assignment_status <> 'Cancelled'
                LIMIT 1
            ");
            $stmt->execute([$assignmentId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT a.assignment_id, p.project_id, p.client_id, pr.freelancer_id, a.assignment_status
                FROM Assignment a
                INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
                INNER JOIN Project p ON pr.project_id = p.project_id
                WHERE p.project_id = ?
                  AND a.assignment_status <> 'Cancelled'
                LIMIT 1
            ");
            $stmt->execute([$projectId]);
        }
        $match = $stmt->fetch();

        if (!$match) {
            set_flash('error', 'Reviews can only be submitted for assignments with an active or completed status.');
            redirect($fallback);
        }

        $reviewerType = ($role === 'client') ? 'Client' : 'Freelancer';
        if ($role === 'client' && (int)$match['client_id'] !== $userId) {
            set_flash('error', 'Unauthorized: you do not own this project.');
            redirect($fallback);
        }
        if ($role === 'freelancer' && (int)$match['freelancer_id'] !== $userId) {
            set_flash('error', 'Unauthorized: you are not assigned to this project.');
            redirect($fallback);
        }

        $ins = $pdo->prepare("
            INSERT INTO Review (assignment_id, reviewer_type, rating, comment, review_date)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $ins->execute([
            (int)$match['assignment_id'],
            $reviewerType,
            $rating,
            $comment,
        ]);

        set_flash('success', 'Your review has been published!');
        redirect($fallback);
    }

    if ($role === 'admin' && $action === 'admin_delete_review') {
        $reviewId = (int)($_POST['review_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Review WHERE review_id = ?");
        $stmt->execute([$reviewId]);
        set_flash('success', 'Review deleted by administrator.');
        redirect('admin/manage-reviews.php');
    }

    set_flash('error', 'Unauthorized review action.');
    redirect($fallback);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('warning', 'You have already submitted a review for this assignment.');
    } else {
        set_flash('error', 'Unable to save review: ' . ($e->errorInfo[2] ?? $e->getMessage()));
    }
    redirect($fallback);
}
