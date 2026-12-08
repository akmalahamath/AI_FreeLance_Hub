<?php
/**
 * Service Action Handler
 * Freelancer: manage FreelancerService selections.
 * Admin: create, edit, delete Service catalog entries.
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

$fallback = ($role === 'admin') ? 'admin/manage-services.php' : 'freelancer/my-services.php';
require_valid_csrf($fallback);

try {
    if ($role === 'freelancer') {
        if ($action === 'sync_freelancer_services') {
            $selectedIds = array_map('intval', $_POST['service_ids'] ?? []);
            $selectedIds = array_values(array_unique(array_filter($selectedIds, fn($v) => $v > 0)));

            $pdo->beginTransaction();
            $del = $pdo->prepare("DELETE FROM FreelancerService WHERE freelancer_id = ?");
            $del->execute([$userId]);

            if (!empty($selectedIds)) {
                $ins = $pdo->prepare("INSERT INTO FreelancerService (freelancer_id, service_id) VALUES (?, ?)");
                foreach ($selectedIds as $sid) {
                    $ins->execute([$userId, $sid]);
                }
            }
            $pdo->commit();

            set_flash('success', 'Your AI service offerings have been updated.');
            redirect('freelancer/my-services.php');
        }
    }

    if ($role === 'admin') {
        if ($action === 'create_service') {
            $name     = trim($_POST['service_name'] ?? '');
            $category = trim($_POST['service_category'] ?? '');
            $desc     = trim($_POST['description'] ?? '');
            if ($name === '' || $category === '' || $desc === '') {
                set_flash('error', 'Service name, category, and description are required.');
                redirect('admin/manage-services.php');
            }
            $stmt = $pdo->prepare("INSERT INTO Service (service_name, service_category, description, admin_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $category, $desc, $userId]);
            set_flash('success', 'AI service "' . $name . '" created.');
            redirect('admin/manage-services.php');
        }

        if ($action === 'update_service') {
            $serviceId = (int)($_POST['service_id'] ?? 0);
            $name      = trim($_POST['service_name'] ?? '');
            $category  = trim($_POST['service_category'] ?? '');
            $desc      = trim($_POST['description'] ?? '');
            if ($serviceId <= 0 || $name === '' || $category === '' || $desc === '') {
                set_flash('error', 'All fields are required to update a service.');
                redirect('admin/manage-services.php');
            }
            $stmt = $pdo->prepare("UPDATE Service SET service_name = ?, service_category = ?, description = ? WHERE service_id = ?");
            $stmt->execute([$name, $category, $desc, $serviceId]);
            set_flash('success', 'AI service updated.');
            redirect('admin/manage-services.php');
        }

        if ($action === 'delete_service') {
            $serviceId = (int)($_POST['service_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM Service WHERE service_id = ?");
            $stmt->execute([$serviceId]);
            set_flash('success', 'AI service deleted.');
            redirect('admin/manage-services.php');
        }
    }

    set_flash('error', 'Unauthorized or unknown service action.');
    redirect($fallback);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        set_flash('error', 'Cannot delete or duplicate this service because it is already referenced by existing projects or duplicate name.');
    } else {
        set_flash('error', 'Database error while processing service request.');
    }
    redirect($fallback);
}
