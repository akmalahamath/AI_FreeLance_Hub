<?php
/**
 * NexAI Role-Based Dashboard Sidebar
 */
$user = current_user();
$role = strtoupper((string) ($user['role'] ?? ''));
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');

$menuItems = match ($role) {
    'FREELANCER' => [
        ['file' => 'dashboard.php', 'href' => 'freelancer/dashboard.php', 'label' => 'Overview',        'icon' => 'grid'],
        ['file' => 'projects.php',  'href' => 'freelancer/projects.php',  'label' => 'Browse Projects', 'icon' => 'search'],
        ['file' => 'proposals.php', 'href' => 'freelancer/proposals.php', 'label' => 'Proposals & Work','icon' => 'file'],
        ['file' => 'payments.php',  'href' => 'freelancer/payments.php',  'label' => 'Payments & Reviews','icon' => 'dollar'],
        ['file' => 'profile.php',   'href' => 'freelancer/profile.php',   'label' => 'Profile & Skills','icon' => 'user'],
    ],
    'CLIENT' => [
        ['file' => 'dashboard.php',    'href' => 'client/dashboard.php',    'label' => 'Overview',          'icon' => 'grid'],
        ['file' => 'post-project.php', 'href' => 'client/post-project.php', 'label' => 'Post AI Project',   'icon' => 'plus'],
        ['file' => 'projects.php',     'href' => 'client/projects.php',     'label' => 'My Projects',       'icon' => 'briefcase'],
        ['file' => 'proposals.php',    'href' => 'client/proposals.php',    'label' => 'Review Proposals',  'icon' => 'file'],
        ['file' => 'payments.php',     'href' => 'client/payments.php',     'label' => 'Payments & Escrow', 'icon' => 'dollar'],
        ['file' => 'profile.php',      'href' => 'client/profile.php',      'label' => 'Org Profile',       'icon' => 'user'],
    ],
    'ADMIN' => [
        ['file' => 'dashboard.php', 'href' => 'admin/dashboard.php', 'label' => 'Control Center', 'icon' => 'grid'],
        ['file' => 'users.php',     'href' => 'admin/users.php',     'label' => 'Manage Users',   'icon' => 'users'],
        ['file' => 'skills.php',    'href' => 'admin/skills.php',    'label' => 'AI Skills',      'icon' => 'spark'],
        ['file' => 'services.php',  'href' => 'admin/services.php',  'label' => 'AI Services',    'icon' => 'layers'],
        ['file' => 'reports.php',   'href' => 'admin/reports.php',   'label' => 'Platform Reports','icon' => 'chart'],
    ],
    default => [],
};
?>
<aside class="dashboard-sidebar" id="dashboardSidebar" aria-label="Workspace Navigation">
    <div class="sidebar-header">
        <span class="sidebar-role-tag"><?= e(ucfirst(strtolower($role))) ?> Workspace</span>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($menuItems as $item): ?>
            <a href="<?= e(base_url($item['href'])) ?>"
               class="sidebar-link <?= ($currentScript === $item['file']) ? 'active' : '' ?>">
                <?= icon($item['icon'], 18) ?>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="<?= e(base_url('projects.php')) ?>" class="sidebar-link">
            <?= icon('globe', 18) ?>
            <span>Public Marketplace</span>
        </a>
        <a href="<?= e(base_url('logout.php')) ?>" class="sidebar-link sidebar-link-danger">
            <?= icon('logout', 18) ?>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
