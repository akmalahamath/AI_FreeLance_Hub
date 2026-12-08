<?php
/**
 * Top Navigation Bar
 */
$loggedIn  = is_logged_in();
$userRole  = current_user_role();
$userName  = current_user_name();
$dashUrl   = url(role_dashboard_path($userRole));
?>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= e(url('index.php')) ?>" class="brand-logo">
            <img src="<?= e(url('assets/images/logo.png')) ?>" alt="<?= e(APP_NAME) ?> logo" class="brand-logo-img">
            <span class="brand-text">Talent<span>AI</span></span>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
            <ul class="nav-links">
                <li><a href="<?= e(url('index.php')) ?>" class="<?= e(is_active_page('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(url('services.php')) ?>" class="<?= e(is_active_page('services.php')) ?>">AI Services</a></li>
                <li><a href="<?= e(url('projects.php')) ?>" class="<?= e(is_active_page('projects.php')) ?>">Projects</a></li>
                <li><a href="<?= e(url('about.php')) ?>" class="<?= e(is_active_page('about.php')) ?>">About</a></li>
                <li><a href="<?= e(url('contact.php')) ?>" class="<?= e(is_active_page('contact.php')) ?>">Contact</a></li>
            </ul>

            <div class="nav-actions">
                <?php if ($loggedIn): ?>
                    <a href="<?= e($dashUrl) ?>" class="btn btn-outline btn-sm">
                        <?= e(ucfirst($userRole)) ?> Dashboard
                    </a>
                    <a href="<?= e(url('logout.php')) ?>" class="btn btn-primary btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Sign In</a>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Get Started</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
