<?php
/**
 * Role-Based Dashboard Sidebar
 */
$role = current_user_role();
$uid  = current_user_id();
$name = current_user_name();
$avatarUrl = ($role === 'freelancer' || $role === 'client')
    ? get_profile_image_url($role, $uid)
    : url('assets/images/placeholders/avatar-default.svg');

$navItems = [];
if ($role === 'freelancer') {
    $navItems = [
        ['label' => 'Dashboard',       'href' => 'freelancer/dashboard.php',       'icon' => '&#9635;'],
        ['label' => 'My Profile',      'href' => 'freelancer/profile.php',         'icon' => '&#9787;'],
        ['label' => 'Edit Profile',    'href' => 'freelancer/edit-profile.php',    'icon' => '&#9998;'],
        ['label' => 'My Skills',       'href' => 'freelancer/my-skills.php',       'icon' => '&#9881;'],
        ['label' => 'My Services',     'href' => 'freelancer/my-services.php',     'icon' => '&#9733;'],
        ['label' => 'Browse Projects', 'href' => 'freelancer/browse-projects.php', 'icon' => '&#128269;'],
        ['label' => 'My Proposals',    'href' => 'freelancer/my-proposals.php',    'icon' => '&#9993;'],
        ['label' => 'My Assignments',  'href' => 'freelancer/my-assignments.php',  'icon' => '&#128203;'],
        ['label' => 'Payments',        'href' => 'freelancer/payments.php',        'icon' => '&#128179;'],
        ['label' => 'Reviews',         'href' => 'freelancer/reviews.php',         'icon' => '&#11088;'],
    ];
} elseif ($role === 'client') {
    $navItems = [
        ['label' => 'Dashboard',          'href' => 'client/dashboard.php',          'icon' => '&#9635;'],
        ['label' => 'Organisation',       'href' => 'client/profile.php',            'icon' => '&#127970;'],
        ['label' => 'Edit Profile',       'href' => 'client/edit-profile.php',       'icon' => '&#9998;'],
        ['label' => 'Post AI Project',    'href' => 'client/post-project.php',       'icon' => '&#10010;'],
        ['label' => 'My Projects',        'href' => 'client/my-projects.php',        'icon' => '&#128193;'],
        ['label' => 'Proposals',          'href' => 'client/proposals.php',          'icon' => '&#9993;'],
        ['label' => 'Assignments',        'href' => 'client/manage-assignments.php', 'icon' => '&#128203;'],
        ['label' => 'Payments',           'href' => 'client/payments.php',           'icon' => '&#128179;'],
        ['label' => 'Reviews',            'href' => 'client/reviews.php',            'icon' => '&#11088;'],
    ];
} elseif ($role === 'admin') {
    $navItems = [
        ['label' => 'Admin Overview',     'href' => 'admin/dashboard.php',          'icon' => '&#9635;'],
        ['label' => 'Freelancers',        'href' => 'admin/manage-freelancers.php', 'icon' => '&#128104;'],
        ['label' => 'Clients',            'href' => 'admin/manage-clients.php',     'icon' => '&#127970;'],
        ['label' => 'AI Skills',          'href' => 'admin/manage-skills.php',      'icon' => '&#9881;'],
        ['label' => 'AI Services',        'href' => 'admin/manage-services.php',    'icon' => '&#9733;'],
        ['label' => 'Projects',           'href' => 'admin/manage-projects.php',    'icon' => '&#128193;'],
        ['label' => 'Proposals',          'href' => 'admin/manage-proposals.php',   'icon' => '&#9993;'],
        ['label' => 'Payments',           'href' => 'admin/manage-payments.php',    'icon' => '&#128179;'],
        ['label' => 'Reviews',            'href' => 'admin/manage-reviews.php',     'icon' => '&#11088;'],
        ['label' => 'Disputes',           'href' => 'admin/manage-disputes.php',    'icon' => '&#9878;'],
        ['label' => 'Reports & Analytics','href' => 'admin/reports.php',            'icon' => '&#128202;'],
    ];
}
?>
<aside class="dashboard-sidebar" id="dashboardSidebar">
    <div class="sidebar-user">
        <img src="<?= e($avatarUrl) ?>" alt="Profile avatar" class="sidebar-avatar">
        <div class="sidebar-user-meta">
            <div class="sidebar-user-name"><?= e($name) ?></div>
            <span class="badge badge-purple"><?= e(ucfirst($role)) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Workspace Navigation">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= e(url($item['href'])) ?>" class="sidebar-link <?= e(is_active_page($item['href'])) ?>">
                <span class="sidebar-icon"><?= $item['icon'] ?></span>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="<?= e(url('logout.php')) ?>" class="sidebar-link sidebar-logout">
            <span class="sidebar-icon">&#10140;</span>
            <span>Sign Out</span>
        </a>
    </nav>
</aside>
