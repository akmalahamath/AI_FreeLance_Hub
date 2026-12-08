<?php
$pageTitle   = $pageTitle ?? (APP_NAME . ' – AI Projects & Services Freelancing Platform');
$bodyClass   = $bodyClass ?? '';
$extraCss    = $extraCss ?? [];
$isDashboard = $isDashboard ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TalentAI connects organizations with verified AI, Machine Learning, NLP, Computer Vision, and Generative AI freelancers.">
    <title><?= e($pageTitle) ?></title>
<?php
$cssVersion = static function (string $relativePath): string {
    $fullPath = APP_ROOT . '/' . ltrim($relativePath, '/');
    return is_file($fullPath) ? (string)filemtime($fullPath) : '1';
};
?>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=' . $cssVersion('assets/css/style.css'))) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/forms.css?v=' . $cssVersion('assets/css/forms.css'))) ?>">
    <?php foreach ((array)$extraCss as $cssFile):
        $cssRel = 'assets/css/' . ltrim($cssFile, '/');
    ?>
        <link rel="stylesheet" href="<?= e(url($cssRel . '?v=' . $cssVersion($cssRel))) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css?v=' . $cssVersion('assets/css/responsive.css'))) ?>">
</head>
<body class="<?= e(trim(($isDashboard ? 'dashboard-body ' : '') . $bodyClass)) ?>">
<?php require __DIR__ . '/navbar.php'; ?>
<?php if (!$isDashboard): ?>
    <?php
    ob_start();
    require __DIR__ . '/flash_messages.php';
    $flashHtml = trim(ob_get_clean());
    if ($flashHtml !== ''):
    ?>
        <div class="container flash-wrapper">
            <?= $flashHtml ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="dashboard-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-topbar">
                <div>
                    <h1><?= e($pageHeading ?? $pageTitle) ?></h1>
                    <?php if (!empty($pageSubheading)): ?>
                        <p><?= e($pageSubheading) ?></p>
                    <?php endif; ?>
                </div>
                <button type="button" class="sidebar-mobile-btn" id="sidebarMobileToggle">&#9776; Menu</button>
            </div>
            <?php require __DIR__ . '/flash_messages.php'; ?>
<?php endif; ?>
