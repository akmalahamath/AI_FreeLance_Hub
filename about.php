<?php
/**
 * NexAI About Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db_connection();
$totalSkills   = (int) $pdo->query("SELECT COUNT(*) FROM Skill")->fetchColumn();
$totalServices = (int) $pdo->query("SELECT COUNT(*) FROM Service")->fetchColumn();
$totalProjects = (int) $pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn();

$pageTitle = 'About NexAI';
$activePage = 'about';
require __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding: 3.25rem 0;">
    <div class="container">
        <span class="hero-eyebrow"><?= icon('cpu', 14) ?> About the Platform</span>
        <h1 style="max-width:740px;">Purpose-Built for Production <span>Artificial Intelligence</span> Delivery</h1>
        <p class="hero-sub">
            Generic freelancing boards treat AI models like simple web templates. NexAI is engineered from the ground up to align technical requirements, vetted ML/LLM skills, milestone progress tracking, and verified reviews.
        </p>
    </div>
</section>

<section class="section">
    <div class="container grid-3">
        <div class="card">
            <div class="icon-chip mb-2"><?= icon('spark', 20) ?></div>
            <h3>Curated AI Taxonomy</h3>
            <p class="text-muted text-small">
                Every project and specialist profile maps directly to <?= $totalSkills ?> verified AI skills and <?= $totalServices ?> specialized service lines across Machine Learning, Deep Learning, NLP, Computer Vision, and Generative AI.
            </p>
        </div>
        <div class="card">
            <div class="icon-chip icon-chip-purple mb-2"><?= icon('shield', 20) ?></div>
            <h3>Relational Integrity &amp; Security</h3>
            <p class="text-muted text-small">
                Enforced InnoDB relationships, unique proposal constraints, composite assignment verification, CSRF tokens, bcrypt hashing, and role-based access control protect every workflow.
            </p>
        </div>
        <div class="card">
            <div class="icon-chip mb-2"><?= icon('chart', 20) ?></div>
            <h3>End-to-End Accountability</h3>
            <p class="text-muted text-small">
                From the moment a client accepts a proposal across <?= $totalProjects ?>+ projects, automated database triggers synchronize project statuses, payments, and mutual reviews.
            </p>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container grid-2" style="align-items:center;">
        <div>
            <h2>Built for Clients, Freelancers &amp; Platform Admins</h2>
            <p class="text-muted">
                Whether you are an enterprise deploying an internal RAG copilot, a researcher building medical imaging models, or an independent MLOps engineer, NexAI provides tailored workspaces for every role.
            </p>
            <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary">Create Free Account</a>
                <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-outline">Browse Open Projects</a>
            </div>
        </div>
        <div class="card">
            <h3 class="mb-2">Platform Contact &amp; Support</h3>
            <p class="text-small text-muted">Need help onboarding your engineering organization or curating a custom AI skill category?</p>
            <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:0.5rem; font-size:0.92rem;">
                <li><strong>General Support:</strong> support@nexai.io</li>
                <li><strong>Enterprise Partnerships:</strong> enterprise@nexai.io</li>
                <li><strong>Trust &amp; Safety:</strong> compliance@nexai.io</li>
                <li><strong>Operating Hours:</strong> Monday – Friday, 09:00 – 18:00 UTC</li>
            </ul>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
