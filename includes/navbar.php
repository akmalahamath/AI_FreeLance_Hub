<?php
/**
 * NexAI Reusable Navigation Bar
 */
$user = current_user();
$role = $user['role'] ?? null;
?>
<header class="navbar">
    <div class="container navbar-inner">
        <div class="navbar-left">
            <?php if ($isDashboard ?? false): ?>
                <button type="button" class="icon-btn sidebar-toggle" id="sidebarToggle" aria-label="Toggle dashboard menu">
                    <?= icon('menu', 20) ?>
                </button>
            <?php endif; ?>
            <a href="<?= e(base_url('index.php')) ?>" class="brand">
                <span class="brand-mark"><?= icon('cpu', 20) ?></span>
                <span class="brand-text">Nex<span>AI</span></span>
            </a>
        </div>

        <nav class="nav-links" id="primaryNav" aria-label="Primary Navigation">
            <a href="<?= e(base_url('index.php')) ?>" class="nav-link <?= ($activePage === 'home') ? 'active' : '' ?>">Home</a>
            <a href="<?= e(base_url('projects.php')) ?>" class="nav-link <?= ($activePage === 'explore') ? 'active' : '' ?>">Explore Projects</a>
            <a href="<?= e(base_url('talent.php')) ?>" class="nav-link <?= ($activePage === 'talent') ? 'active' : '' ?>">Find AI Talent</a>
            <a href="<?= e(base_url('about.php')) ?>" class="nav-link <?= ($activePage === 'about') ? 'active' : '' ?>">About</a>
        </nav>

        <div class="nav-actions">
            <?php if ($user): ?>
                <a href="<?= e(base_url(dashboard_path_for_role($role))) ?>" class="btn btn-outline btn-sm">
                    <?= icon('grid', 15) ?>
                    <span>Dashboard</span>
                </a>
                <div class="user-pill" title="<?= e($user['email']) ?>">
                    <span class="user-avatar-sm"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                    <span class="user-pill-meta">
                        <strong><?= e($user['name']) ?></strong>
                        <small><?= e(ucfirst(strtolower((string) $role))) ?></small>
                    </span>
                </div>
                <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-ghost btn-sm" title="Sign out">
                    <?= icon('logout', 16) ?>
                    <span class="hide-sm">Logout</span>
                </a>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-sm">Get Started</a>
            <?php endif; ?>
            <button type="button" class="icon-btn nav-mobile-toggle" id="navMobileToggle" aria-label="Toggle navigation menu">
                <?= icon('menu', 20) ?>
            </button>
        </div>
    </div>
</header>
