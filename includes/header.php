<?php
/**
 * NexAI Reusable HTML5 Document Header
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';

$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . APP_NAME
    : APP_NAME . ' — ' . APP_TAGLINE;
$activePage = $activePage ?? '';
$isDashboard = $isDashboard ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="NexAI connects organizations with vetted AI engineers, machine learning specialists, and generative AI builders.">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body class="<?= $isDashboard ? 'dashboard-body' : 'public-body' ?>">
<?php require __DIR__ . '/navbar.php'; ?>
<main class="site-main">
<?php if (!$isDashboard): ?>
    <?php $flashes = get_flash_messages(); ?>
    <?php if (!empty($flashes)): ?>
        <div class="container flash-container">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
