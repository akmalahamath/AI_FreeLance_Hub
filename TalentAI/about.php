<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'About TalentAI – AI Projects & Services Platform';

$counts = [
    'skills'   => (int)$pdo->query("SELECT COUNT(*) FROM Skill")->fetchColumn(),
    'services' => (int)$pdo->query("SELECT COUNT(*) FROM Service")->fetchColumn(),
    'projects' => (int)$pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn(),
    'reviews'  => (int)$pdo->query("SELECT COUNT(*) FROM Review")->fetchColumn(),
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>About TalentAI</h1>
        <p>Connecting enterprises, startups, and research teams with specialized Artificial Intelligence practitioners through a transparent, structured freelancing workflow.</p>
    </div>
</section>

<section class="section section-white">
    <div class="container grid-2">
        <div>
            <div class="section-kicker">Our Mission</div>
            <h2 class="section-title mb-2">Bridging the Applied AI Talent Gap</h2>
            <p class="text-muted mb-2">
                Delivering production AI systems requires specialized skills across data engineering, model training, retrieval-augmented generation, edge optimization, and MLOps monitoring. TalentAI provides a dedicated marketplace where project requirements, technical skills, proposals, assignments, and payments remain aligned in a single relational workflow.
            </p>
            <p class="text-muted">
                Every service category and technical skill on TalentAI is curated by platform administrators so organizations can scope engagements accurately and specialists can showcase verified domain capabilities.
            </p>
        </div>
        <div class="grid-2">
            <div class="card">
                <div class="kpi-label">Curated AI Skills</div>
                <div class="kpi-value"><?= $counts['skills'] ?></div>
                <p class="card-text">Across ML, DL, NLP, Vision, GenAI, and Analytics.</p>
            </div>
            <div class="card">
                <div class="kpi-label">AI Service Offerings</div>
                <div class="kpi-value"><?= $counts['services'] ?></div>
                <p class="card-text">Standardized solution categories ready to scope.</p>
            </div>
            <div class="card">
                <div class="kpi-label">Published Projects</div>
                <div class="kpi-value"><?= $counts['projects'] ?></div>
                <p class="card-text">Real client engagements across 10+ countries.</p>
            </div>
            <div class="card">
                <div class="kpi-label">Verified Reviews</div>
                <div class="kpi-value"><?= $counts['reviews'] ?></div>
                <p class="card-text">Participant-validated project feedback.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header centered">
            <div class="section-kicker">Platform Roles</div>
            <h2 class="section-title">Three Dedicated Workspaces</h2>
        </div>
        <div class="grid-3">
            <div class="card">
                <h3 class="card-title">AI Freelancers</h3>
                <p class="card-text">Manage your hourly rate, showcase AI skills with proficiency levels, link service offerings, browse open projects, submit proposals, and monitor assignments and payments.</p>
                <div class="mt-2"><a href="<?= e(url('register.php?role=freelancer')) ?>" class="btn btn-primary btn-sm">Register as Freelancer</a></div>
            </div>
            <div class="card">
                <h3 class="card-title">Clients &amp; Organizations</h3>
                <p class="card-text">Publish AI projects with required skills, review competing freelancer proposals, accept the best fit to create an assignment, track payments, and leave project reviews.</p>
                <div class="mt-2"><a href="<?= e(url('register.php?role=client')) ?>" class="btn btn-secondary btn-sm">Register as Client</a></div>
            </div>
            <div class="card">
                <h3 class="card-title">Platform Administrators</h3>
                <p class="card-text">Curate the official AI Skill and Service catalogs, oversee freelancer and client accounts, monitor payments and reviews, and analyze platform-wide reports.</p>
                <div class="mt-2"><a href="<?= e(url('login.php')) ?>" class="btn btn-outline-dark btn-sm">Admin Sign In</a></div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
