<?php
/**
 * NexAI Administrator Management Handler (POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('admin/dashboard.php');
}

$pdo     = get_db_connection();
$adminId = current_user()['id'];
$action  = $_POST['action'] ?? '';

if ($action === 'toggle_freelancer_status') {
    $id     = (int) ($_POST['freelancer_id'] ?? 0);
    $status = strtoupper(trim($_POST['account_status'] ?? 'ACTIVE'));
    if (!in_array($status, ['ACTIVE', 'SUSPENDED', 'PENDING'], true)) $status = 'ACTIVE';
    $stmt = $pdo->prepare("UPDATE Freelancer SET account_status = ? WHERE freelancer_id = ?");
    $stmt->execute([$status, $id]);
    set_flash('success', 'Freelancer account status updated to ' . $status . '.');
    redirect('admin/users.php');
}

if ($action === 'toggle_client_status') {
    $id     = (int) ($_POST['client_id'] ?? 0);
    $status = strtoupper(trim($_POST['account_status'] ?? 'ACTIVE'));
    if (!in_array($status, ['ACTIVE', 'SUSPENDED', 'PENDING'], true)) $status = 'ACTIVE';
    $stmt = $pdo->prepare("UPDATE Client SET account_status = ? WHERE client_id = ?");
    $stmt->execute([$status, $id]);
    set_flash('success', 'Client account status updated to ' . $status . '.');
    redirect('admin/users.php');
}

if ($action === 'create_skill' || $action === 'update_skill') {
    $skillId  = (int) ($_POST['skill_id'] ?? 0);
    $name     = trim($_POST['skill_name'] ?? '');
    $category = trim($_POST['skill_category'] ?? 'Machine Learning');
    $desc     = trim($_POST['description'] ?? '');

    if ($name === '') {
        set_flash('danger', 'Skill name is required.');
        redirect('admin/skills.php');
    }

    try {
        if ($action === 'create_skill') {
            $stmt = $pdo->prepare("INSERT INTO Skill (skill_name, skill_category, description, admin_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $category, $desc, $adminId]);
            set_flash('success', 'AI skill "' . $name . '" added.');
        } else {
            $stmt = $pdo->prepare("UPDATE Skill SET skill_name = ?, skill_category = ?, description = ? WHERE skill_id = ?");
            $stmt->execute([$name, $category, $desc, $skillId]);
            set_flash('success', 'AI skill updated.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Could not save skill (name may already exist).');
    }
    redirect('admin/skills.php');
}

if ($action === 'delete_skill') {
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM Skill WHERE skill_id = ?");
        $stmt->execute([$skillId]);
        set_flash('info', 'Skill deleted.');
    } catch (PDOException $e) {
        set_flash('warning', 'Cannot delete this skill because it is linked to existing freelancers or projects.');
    }
    redirect('admin/skills.php');
}

if ($action === 'create_service' || $action === 'update_service') {
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $name      = trim($_POST['service_name'] ?? '');
    $category  = trim($_POST['service_category'] ?? 'Machine Learning');
    $desc      = trim($_POST['description'] ?? '');

    if ($name === '' || $desc === '') {
        set_flash('danger', 'Service name and description are required.');
        redirect('admin/services.php');
    }

    try {
        if ($action === 'create_service') {
            $stmt = $pdo->prepare("INSERT INTO Service (service_name, service_category, description, admin_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $category, $desc, $adminId]);
            set_flash('success', 'AI service "' . $name . '" created.');
        } else {
            $stmt = $pdo->prepare("UPDATE Service SET service_name = ?, service_category = ?, description = ? WHERE service_id = ?");
            $stmt->execute([$name, $category, $desc, $serviceId]);
            set_flash('success', 'AI service updated.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Could not save service (name may already exist).');
    }
    redirect('admin/services.php');
}

if ($action === 'delete_service') {
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM Service WHERE service_id = ?");
        $stmt->execute([$serviceId]);
        set_flash('info', 'Service deleted.');
    } catch (PDOException $e) {
        set_flash('warning', 'Cannot delete this service because it is used by existing freelancers or projects.');
    }
    redirect('admin/services.php');
}

if ($action === 'update_project_status') {
    $projectId = (int) ($_POST['project_id'] ?? 0);
    $status    = strtoupper(trim($_POST['project_status'] ?? 'OPEN'));
    if (!in_array($status, ['OPEN', 'IN_PROGRESS', 'COMPLETED', 'ON_HOLD', 'CANCELLED'], true)) {
        set_flash('danger', 'Invalid project status.');
        redirect('admin/reports.php');
    }
    $stmt = $pdo->prepare("UPDATE Project SET project_status = ? WHERE project_id = ?");
    $stmt->execute([$status, $projectId]);
    set_flash('success', 'Project status updated.');
    redirect('admin/reports.php');
}

set_flash('danger', 'Unknown admin action.');
redirect('admin/dashboard.php');
