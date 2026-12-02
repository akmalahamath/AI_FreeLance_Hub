<?php
/**
 * NexAI Payment Recording & Status Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['CLIENT', 'ADMIN']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect(dashboard_path_for_role(current_role()));
}

$pdo    = get_db_connection();
$user   = current_user();
$action = $_POST['action'] ?? '';

if ($action === 'create_payment') {
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
    $amount       = $_POST['amount'] ?? '';
    $method       = trim($_POST['payment_method'] ?? 'Escrow Release');
    $status       = strtoupper(trim($_POST['payment_status'] ?? 'COMPLETED'));
    $notes        = trim($_POST['notes'] ?? '');

    if ($assignmentId <= 0 || !is_numeric($amount) || (float) $amount <= 0) {
        set_flash('danger', 'Please select a valid assignment and enter a payment amount greater than zero.');
        redirect($user['role'] === 'ADMIN' ? 'admin/reports.php' : 'client/payments.php');
    }
    if (!in_array($method, ['Card', 'Bank Transfer', 'PayPal', 'Escrow Release'], true)) {
        $method = 'Escrow Release';
    }
    if (!in_array($status, ['PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'], true)) {
        $status = 'COMPLETED';
    }

    if ($user['role'] === 'CLIENT') {
        $own = $pdo->prepare("
            SELECT 1
              FROM Assignment a
              JOIN Project pr ON a.project_id = pr.project_id
             WHERE a.assignment_id = ? AND pr.client_id = ?
        ");
        $own->execute([$assignmentId, $user['id']]);
        if (!$own->fetchColumn()) {
            set_flash('danger', 'Unauthorized: you can only record payments for your own projects.');
            redirect('client/payments.php');
        }
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO Payment (assignment_id, amount, payment_method, payment_status, payment_date, notes)
            VALUES (?, ?, ?, ?, NOW(), ?)
        ");
        $stmt->execute([$assignmentId, (float) $amount, $method, $status, $notes]);
        set_flash('success', 'Payment record saved successfully.');
    } catch (PDOException $e) {
        set_flash('danger', 'Payment validation error: ' . $e->getMessage());
    }

    redirect($user['role'] === 'ADMIN' ? 'admin/reports.php' : 'client/payments.php');
}

if ($action === 'update_payment_status') {
    require_role('ADMIN');
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $status    = strtoupper(trim($_POST['payment_status'] ?? 'COMPLETED'));
    if (!in_array($status, ['PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'], true)) {
        set_flash('danger', 'Invalid payment status.');
        redirect('admin/reports.php');
    }
    $stmt = $pdo->prepare("UPDATE Payment SET payment_status = ? WHERE payment_id = ?");
    $stmt->execute([$status, $paymentId]);
    set_flash('success', 'Payment status updated.');
    redirect('admin/reports.php');
}

set_flash('danger', 'Unknown payment action.');
redirect(dashboard_path_for_role($user['role']));
