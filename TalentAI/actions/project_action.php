<?php
/**
 * Project Action Handler
 * Client: create, edit, delete own projects and manage ProjectSkill mappings.
 * Admin: update project status or remove projects.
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

$fallback = ($role === 'admin') ? 'admin/manage-projects.php' : 'client/my-projects.php';
require_valid_csrf($fallback);

$validStatuses = ['Open', 'In Progress', 'Completed', 'Cancelled'];

try {
    if ($role === 'client' && $action === 'create_project') {
        $serviceId   = (int)($_POST['service_id'] ?? 0);
        $title       = trim($_POST['project_title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $budget      = (float)($_POST['budget'] ?? 0);
        $deadline    = trim($_POST['deadline'] ?? '');
        $skillIds    = array_values(array_unique(array_filter(array_map('intval', $_POST['skill_ids'] ?? []), fn($v) => $v > 0)));

        if ($serviceId <= 0 || $title === '' || strlen($description) < 15 || $budget <= 0 || $deadline === '') {
            set_flash('error', 'Please complete all required project fields (description >= 15 chars, budget > 0).');
            redirect('client/post-project.php');
        }
        if (empty($skillIds)) {
            set_flash('error', 'Please select at least one required AI skill.');
            redirect('client/post-project.php');
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO Project (client_id, service_id, project_title, description, budget, deadline, project_status)
            VALUES (?, ?, ?, ?, ?, ?, 'Open')
        ");
        $stmt->execute([$userId, $serviceId, $title, $description, round($budget, 2), $deadline]);
        $projectId = (int)$pdo->lastInsertId();

        $psStmt = $pdo->prepare("INSERT INTO ProjectSkill (project_id, skill_id) VALUES (?, ?)");
        foreach ($skillIds as $sid) {
            $psStmt->execute([$projectId, $sid]);
        }
        $pdo->commit();

        if (!empty($_FILES['project_file']) && $_FILES['project_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            save_project_file($projectId, $_FILES['project_file']);
        }

        set_flash('success', 'AI project "' . $title . '" published successfully!');
        redirect('client/project-details.php?id=' . $projectId);
    }

    if ($role === 'client' && $action === 'update_project') {
        $projectId   = (int)($_POST['project_id'] ?? 0);
        $serviceId   = (int)($_POST['service_id'] ?? 0);
        $title       = trim($_POST['project_title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $budget      = (float)($_POST['budget'] ?? 0);
        $deadline    = trim($_POST['deadline'] ?? '');
        $status      = trim($_POST['project_status'] ?? 'Open');
        $skillIds    = array_values(array_unique(array_filter(array_map('intval', $_POST['skill_ids'] ?? []), fn($v) => $v > 0)));

        $ownStmt = $pdo->prepare("SELECT project_id FROM Project WHERE project_id = ? AND client_id = ?");
        $ownStmt->execute([$projectId, $userId]);
        if (!$ownStmt->fetch()) {
            set_flash('error', 'Unauthorized: you can only edit your own projects.');
            redirect('client/my-projects.php');
        }

        if ($serviceId <= 0 || $title === '' || strlen($description) < 15 || $budget <= 0 || $deadline === '' || !in_array($status, $validStatuses, true)) {
            set_flash('error', 'Please fill out all project fields with valid values.');
            redirect('client/project-details.php?id=' . $projectId);
        }

        $pdo->beginTransaction();
        $upd = $pdo->prepare("
            UPDATE Project
               SET service_id = ?, project_title = ?, description = ?, budget = ?, deadline = ?, project_status = ?
             WHERE project_id = ? AND client_id = ?
        ");
        $upd->execute([$serviceId, $title, $description, round($budget, 2), $deadline, $status, $projectId, $userId]);

        $pdo->prepare("DELETE FROM ProjectSkill WHERE project_id = ?")->execute([$projectId]);
        $psStmt = $pdo->prepare("INSERT INTO ProjectSkill (project_id, skill_id) VALUES (?, ?)");
        foreach ($skillIds as $sid) {
            $psStmt->execute([$projectId, $sid]);
        }
        $pdo->commit();

        if (!empty($_FILES['project_file']) && $_FILES['project_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            save_project_file($projectId, $_FILES['project_file']);
        }

        set_flash('success', 'Project details updated.');
        redirect('client/project-details.php?id=' . $projectId);
    }

    if ($role === 'client' && $action === 'delete_project') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Project WHERE project_id = ? AND client_id = ?");
        $stmt->execute([$projectId, $userId]);
        if ($stmt->rowCount() > 0) {
            delete_project_files($projectId);
            set_flash('success', 'Project deleted.');
        } else {
            set_flash('error', 'Project not found or unauthorized.');
        }
        redirect('client/my-projects.php');
    }

    if ($role === 'admin' && $action === 'admin_update_status') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $status    = trim($_POST['project_status'] ?? '');
        if ($projectId <= 0 || !in_array($status, $validStatuses, true)) {
            set_flash('error', 'Invalid project status update.');
            redirect('admin/manage-projects.php');
        }
        $stmt = $pdo->prepare("UPDATE Project SET project_status = ? WHERE project_id = ?");
        $stmt->execute([$status, $projectId]);
        set_flash('success', 'Project status updated.');
        redirect('admin/manage-projects.php');
    }

    if ($role === 'admin' && $action === 'admin_delete_project') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM Project WHERE project_id = ?");
        $stmt->execute([$projectId]);
        delete_project_files($projectId);
        set_flash('success', 'Project removed by administrator.');
        redirect('admin/manage-projects.php');
    }

    set_flash('error', 'Unauthorized project action.');
    redirect($fallback);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Project action error: ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        set_flash('error', 'Cannot delete this project because it has existing assignments, payments, reviews, or disputes.');
    } else {
        set_flash('error', $e->errorInfo[2] ?? $e->getMessage());
    }
    redirect($fallback);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Project action error: ' . $e->getMessage());
    set_flash('error', $e->getMessage());
    redirect($fallback);
}
