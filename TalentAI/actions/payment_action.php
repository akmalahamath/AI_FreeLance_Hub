<?php
/**
 * Payment Record Action Handler
 * Payment records start as Pending and are only marked Completed upon explicit confirmation.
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

$fallback = ($role === 'admin') ? 'admin/manage-payments.php' : 'client/payments.php';
require_valid_csrf($fallback);

try {
    if ($role === 'client' && $action === 'create_payment') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $amount       = (float)($_POST['amount'] ?? 0);

        if ($assignmentId <= 0 || $amount <= 0) {
            set_flash('error', 'Valid assignment and positive payment amount are required.');
            redirect('client/payments.php');
        }

        // Verify ownership of assignment via Assignment -> Proposal -> Project
        $own = $pdo->prepare("
            SELECT a.assignment_id, a.assignment_status
            FROM Assignment a
            INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
            INNER JOIN Project p ON pr.project_id = p.project_id
            WHERE a.assignment_id = ? AND p.client_id = ?
        ");
        $own->execute([$assignmentId, $userId]);
        $assign = $own->fetch();

        if (!$assign) {
            set_flash('error', 'Unauthorized: assignment not found on your projects.');
            redirect('client/payments.php');
        }
        if ($assign['assignment_status'] === 'Cancelled') {
            set_flash('error', 'Cannot record a payment for a cancelled assignment.');
            redirect('client/payments.php');
        }

        // Always create as Pending until explicitly confirmed
        $ins = $pdo->prepare("
            INSERT INTO Payment (assignment_id, amount, payment_date, payment_status)
            VALUES (?, ?, NOW(), 'Pending')
        ");
        $ins->execute([$assignmentId, round($amount, 2)]);

        set_flash('success', 'Payment record created with Pending status. Confirm payment once disbursement is verified.');
        redirect('client/payments.php');
    }

    if ($role === 'client' && $action === 'confirm_payment') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $upd = $pdo->prepare("
            UPDATE Payment pay
            INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
            INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
            INNER JOIN Project p ON pr.project_id = p.project_id
               SET pay.payment_status = 'Completed',
                   pay.payment_date = NOW()
             WHERE pay.payment_id = ? AND p.client_id = ? AND pay.payment_status = 'Pending'
        ");
        $upd->execute([$paymentId, $userId]);
        if ($upd->rowCount() > 0) {
            set_flash('success', 'Payment confirmed as Completed.');
        } else {
            set_flash('error', 'Only your Pending payments can be confirmed.');
        }
        redirect('client/payments.php');
    }

    if ($role === 'client' && $action === 'cancel_payment') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $upd = $pdo->prepare("
            UPDATE Payment pay
            INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
            INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
            INNER JOIN Project p ON pr.project_id = p.project_id
               SET pay.payment_status = 'Failed'
             WHERE pay.payment_id = ? AND p.client_id = ? AND pay.payment_status = 'Pending'
        ");
        $upd->execute([$paymentId, $userId]);
        if ($upd->rowCount() > 0) {
            set_flash('info', 'Pending payment marked as Failed.');
        } else {
            set_flash('error', 'Only your Pending payments can be marked as Failed.');
        }
        redirect('client/payments.php');
    }

    if ($role === 'admin' && $action === 'admin_update_payment') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $status    = trim($_POST['payment_status'] ?? '');
        if ($paymentId <= 0 || !in_array($status, ['Pending', 'Completed', 'Failed', 'Refunded'], true)) {
            set_flash('error', 'Invalid payment status.');
            redirect('admin/manage-payments.php');
        }
        $call = $pdo->prepare("CALL sp_update_payment_status(?, ?)");
        $call->execute([$paymentId, $status]);
        $call->closeCursor();
        set_flash('success', 'Payment status updated by administrator.');
        redirect('admin/manage-payments.php');
    }

    set_flash('error', 'Unauthorized payment action.');
    redirect($fallback);
} catch (PDOException $e) {
    error_log('Payment action error: ' . $e->getMessage());
    set_flash('error', $e->errorInfo[2] ?? $e->getMessage());
    redirect($fallback);
} catch (Throwable $e) {
    error_log('Payment action error: ' . $e->getMessage());
    set_flash('error', $e->getMessage());
    redirect($fallback);
}
