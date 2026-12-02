<?php
/**
 * NexAI Project CRUD Handler (Client POST only)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('CLIENT');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('client/projects.php');
}

$pdo      = get_db_connection();
$clientId = current_user()['id'];
$action   = $_POST['action'] ?? '';

$allowedDocMimes = [
    'application/pdf'  => 'pdf',
    'text/plain'       => 'txt',
    'image/png'        => 'png',
    'image/jpeg'       => 'jpg',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
];

if ($action === 'create_project' || $action === 'update_project') {
    $projectId    = (int) ($_POST['project_id'] ?? 0);
    $serviceId    = (int) ($_POST['service_id'] ?? 0);
    $title        = trim($_POST['project_title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $budget       = $_POST['budget'] ?? '';
    $deadline     = trim($_POST['deadline'] ?? '');
    $skillIds     = array_map('intval', $_POST['skill_ids'] ?? []);
    $skillIds     = array_values(array_unique(array_filter($skillIds, fn($id) => $id > 0)));

    if ($title === '' || $serviceId <= 0 || $description === '' || !is_numeric($budget) || (float) $budget <= 0 || $deadline === '') {
        set_flash('danger', 'Please complete all required project fields with a positive budget and deadline.');
        redirect($projectId > 0 ? 'client/post-project.php?edit=' . $projectId : 'client/post-project.php');
    }

    $upload = handle_file_upload($_FILES['attachment'] ?? [], 'projects', $allowedDocMimes, 5242880);
    if (!$upload['ok']) {
        set_flash('danger', $upload['error']);
        redirect($projectId > 0 ? 'client/post-project.php?edit=' . $projectId : 'client/post-project.php');
    }

    $pdo->beginTransaction();
    try {
        if ($action === 'create_project') {
            $stmt = $pdo->prepare("
                INSERT INTO Project (client_id, service_id, project_title, description, requirements, budget, deadline, attachment_path, project_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'OPEN')
            ");
            $stmt->execute([$clientId, $serviceId, $title, $description, $requirements, (float) $budget, $deadline, $upload['path']]);
            $projectId = (int) $pdo->lastInsertId();
            $msg = 'AI project published successfully!';
        } else {
            // Ownership check
            $ownStmt = $pdo->prepare("SELECT project_id, attachment_path FROM Project WHERE project_id = ? AND client_id = ?");
            $ownStmt->execute([$projectId, $clientId]);
            $existing = $ownStmt->fetch();
            if (!$existing) {
                throw new RuntimeException('You can only edit your own projects.');
            }
            $attachmentPath = $upload['path'] ?? $existing['attachment_path'];
            $status = strtoupper(trim($_POST['project_status'] ?? 'OPEN'));
            if (!in_array($status, ['OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED', 'ON_HOLD'], true)) {
                $status = 'OPEN';
            }

            $stmt = $pdo->prepare("
                UPDATE Project
                   SET service_id = ?, project_title = ?, description = ?, requirements = ?,
                       budget = ?, deadline = ?, attachment_path = ?, project_status = ?
                 WHERE project_id = ? AND client_id = ?
            ");
            $stmt->execute([$serviceId, $title, $description, $requirements, (float) $budget, $deadline, $attachmentPath, $status, $projectId, $clientId]);

            $pdo->prepare("DELETE FROM ProjectSkill WHERE project_id = ?")->execute([$projectId]);
            $msg = 'Project details updated successfully.';
        }

        if (!empty($skillIds)) {
            $insSkill = $pdo->prepare("INSERT INTO ProjectSkill (project_id, skill_id, required_level) VALUES (?, ?, 'Intermediate')");
            foreach ($skillIds as $sid) {
                $insSkill->execute([$projectId, $sid]);
            }
        }

        $pdo->commit();
        set_flash('success', $msg);
        redirect('client/projects.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('danger', 'Could not save project: ' . $e->getMessage());
        redirect('client/post-project.php');
    }
}

if ($action === 'delete_project') {
    $projectId = (int) ($_POST['project_id'] ?? 0);

    $ownStmt = $pdo->prepare("SELECT project_id FROM Project WHERE project_id = ? AND client_id = ?");
    $ownStmt->execute([$projectId, $clientId]);
    if (!$ownStmt->fetch()) {
        set_flash('danger', 'Unauthorized: you can only delete your own projects.');
        redirect('client/projects.php');
    }

    $hasAssign = $pdo->prepare("SELECT COUNT(*) FROM Assignment WHERE project_id = ?");
    $hasAssign->execute([$projectId]);
    if ((int) $hasAssign->fetchColumn() > 0) {
        set_flash('warning', 'Projects with existing assignments cannot be deleted. Cancel the assignment or mark the project On Hold.');
        redirect('client/projects.php');
    }

    $del = $pdo->prepare("DELETE FROM Project WHERE project_id = ? AND client_id = ?");
    $del->execute([$projectId, $clientId]);
    set_flash('info', 'Project deleted.');
    redirect('client/projects.php');
}

set_flash('danger', 'Invalid project action.');
redirect('client/projects.php');
