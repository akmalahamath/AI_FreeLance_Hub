<?php
/**
 * Skill Action Handler
 * Freelancer: manage FreelancerSkill records.
 * Admin: create, edit, delete Skill catalog entries.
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

$fallback = ($role === 'admin') ? 'admin/manage-skills.php' : 'freelancer/my-skills.php';
require_valid_csrf($fallback);

$validProficiencies = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];

try {
    // Freelancer actions
    if ($role === 'freelancer') {
        if ($action === 'add_freelancer_skill') {
            $skillId     = (int)($_POST['skill_id'] ?? 0);
            $proficiency = trim($_POST['proficiency_level'] ?? 'Intermediate');

            if ($skillId <= 0 || !in_array($proficiency, $validProficiencies, true)) {
                set_flash('error', 'Please select a valid skill and proficiency level.');
                redirect('freelancer/my-skills.php');
            }

            $stmt = $pdo->prepare("
                INSERT INTO FreelancerSkill (freelancer_id, skill_id, proficiency_level)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE proficiency_level = VALUES(proficiency_level)
            ");
            $stmt->execute([$userId, $skillId, $proficiency]);
            set_flash('success', 'AI skill saved to your profile.');
            redirect('freelancer/my-skills.php');
        }

        if ($action === 'remove_freelancer_skill') {
            $skillId = (int)($_POST['skill_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM FreelancerSkill WHERE freelancer_id = ? AND skill_id = ?");
            $stmt->execute([$userId, $skillId]);
            set_flash('info', 'Skill removed from your profile.');
            redirect('freelancer/my-skills.php');
        }
    }

    // Admin actions
    if ($role === 'admin') {
        if ($action === 'create_skill') {
            $name     = trim($_POST['skill_name'] ?? '');
            $category = trim($_POST['skill_category'] ?? '');
            if ($name === '' || $category === '') {
                set_flash('error', 'Skill name and category are required.');
                redirect('admin/manage-skills.php');
            }
            $stmt = $pdo->prepare("INSERT INTO Skill (skill_name, skill_category, admin_id) VALUES (?, ?, ?)");
            $stmt->execute([$name, $category, $userId]);
            set_flash('success', 'New AI skill "' . $name . '" added.');
            redirect('admin/manage-skills.php');
        }

        if ($action === 'update_skill') {
            $skillId  = (int)($_POST['skill_id'] ?? 0);
            $name     = trim($_POST['skill_name'] ?? '');
            $category = trim($_POST['skill_category'] ?? '');
            if ($skillId <= 0 || $name === '' || $category === '') {
                set_flash('error', 'Valid skill ID, name, and category are required.');
                redirect('admin/manage-skills.php');
            }
            $stmt = $pdo->prepare("UPDATE Skill SET skill_name = ?, skill_category = ? WHERE skill_id = ?");
            $stmt->execute([$name, $category, $skillId]);
            set_flash('success', 'AI skill updated.');
            redirect('admin/manage-skills.php');
        }

        if ($action === 'delete_skill') {
            $skillId = (int)($_POST['skill_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM Skill WHERE skill_id = ?");
            $stmt->execute([$skillId]);
            set_flash('success', 'AI skill deleted.');
            redirect('admin/manage-skills.php');
        }
    }

    set_flash('error', 'Unauthorized or unknown skill action.');
    redirect($fallback);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('error', 'This skill name already exists or is currently referenced.');
    } else {
        set_flash('error', 'Database error while processing skill request.');
    }
    redirect($fallback);
}
