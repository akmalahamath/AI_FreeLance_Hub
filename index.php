<?php
/**
 * NexAI Public Homepage
 * Displays live marketplace data from nexai_database.
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db_connection();

// 1. Live Platform Statistics
$stats = [
    'freelancers' => (int) $pdo->query("SELECT COUNT(*) FROM Freelancer WHERE account_status = 'ACTIVE'")->fetchColumn(),
    'projects'    => (int) $pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn(),
    'escrow'      => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE payment_status = 'COMPLETED'")->fetchColumn(),
    'avg_rating'  => (float) $pdo->query("SELECT COALESCE(ROUND(AVG(rating), 1), 5.0) FROM Review")->fetchColumn(),
];

// 2. Popular AI Service Categories (6 cards)
$categories = $pdo->query("
    SELECT s.service_category,
           COUNT(DISTINCT s.service_id) AS service_count,
           COUNT(DISTINCT p.project_id) AS project_count
      FROM Service s
      LEFT JOIN Project p ON s.service_id = p.service_id
     GROUP BY s.service_category
     ORDER BY project_count DESC, service_count DESC
     LIMIT 6
")->fetchAll();

// 3. Featured Freelance Services (6 cards)
$featuredServices = $pdo->query("
    SELECT fs.custom_rate, fs.delivery_days, fs.service_tagline,
           s.service_name, s.service_category,
           f.freelancer_id, f.full_name, f.country, f.profile_image,
           fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating
      FROM FreelancerService fs
      JOIN Service s ON fs.service_id = s.service_id
      JOIN Freelancer f ON fs.freelancer_id = f.freelancer_id
     WHERE f.account_status = 'ACTIVE'
     ORDER BY avg_rating DESC, fs.custom_rate ASC
     LIMIT 6
")->fetchAll();

// 4. Recent Open Projects (6 cards)
$recentProjects = $pdo->query("
    SELECT pr.project_id, pr.project_title, pr.description, pr.budget, pr.deadline, pr.project_status,
           s.service_name, s.service_category,
           c.organisation_name, c.country,
           fn_project_proposal_count(pr.project_id) AS proposal_count
      FROM Project pr
      JOIN Service s ON pr.service_id = s.service_id
      JOIN Client c ON pr.client_id = c.client_id
     WHERE pr.project_status = 'OPEN'
     ORDER BY pr.created_at DESC, pr.project_id DESC
     LIMIT 6
")->fetchAll();

// Fetch skills for those recent projects
$projectSkillsMap = [];
if (!empty($recentProjects)) {
    $ids = array_column($recentProjects, 'project_id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtSkills = $pdo->prepare("
        SELECT ps.project_id, sk.skill_name
          FROM ProjectSkill ps
          JOIN Skill sk ON ps.skill_id = sk.skill_id
         WHERE ps.project_id IN ($placeholders)
    ");
    $stmtSkills->execute($ids);
    foreach ($stmtSkills->fetchAll() as $row) {
        $projectSkillsMap[$row['project_id']][] = $row['skill_name'];
    }
}

// 5. Featured Freelancers (4 cards from vw_freelancer_summary)
$featuredFreelancers = $pdo->query("
    SELECT *
      FROM vw_freelancer_summary
     WHERE account_status = 'ACTIVE'
     ORDER BY avg_rating DESC, completed_assignments DESC, skill_count DESC
     LIMIT 4
")->fetchAll();

// 6. Verified Client & Freelancer Testimonials (3 cards)
$testimonials = $pdo->query("
    SELECT r.rating, r.comment, r.reviewer_type, r.created_at,
           pr.project_title,
           c.organisation_name, c.contact_name,
           f.full_name AS freelancer_name, f.professional_title
      FROM Review r
      JOIN Project pr ON r.project_id = pr.project_id
      JOIN Client c ON r.client_id = c.client_id
      JOIN Freelancer f ON r.freelancer_id = f.freelancer_id
     ORDER BY r.rating DESC, r.review_id DESC
     LIMIT 3
")->fetchAll();

$pageTitle = 'AI Projects & Services Freelancing Platform';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- 1. Hero Section -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow"><?= icon('spark', 14) ?> Specialized Marketplace for Artificial Intelligence</span>
            <h1>Hire Elite <span>AI Engineers</span> &amp; Launch Production Models Faster</h1>
            <p class="hero-sub">
                NexAI connects organizations with vetted Machine Learning scientists, Generative AI architects, NLP specialists, and Computer Vision builders—backed by transparent milestone tracking and secure payment records.
            </p>
            <div class="hero-cta">
                <a href="<?= e(base_url('talent.php')) ?>" class="btn btn-primary btn-lg">
                    <?= icon('users', 18) ?>
                    <span>Find AI Talent</span>
                </a>
                <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-outline-light btn-lg">
                    <?= icon('briefcase', 18) ?>
                    <span>Explore Projects</span>
                </a>
            </div>
            <div class="hero-trust">
                <span><?= icon('check', 16) ?> Vetted AI Specialists</span>
                <span><?= icon('shield', 16) ?> Milestone Escrow Tracking</span>
                <span><?= icon('star', 16) ?> Verified Peer Reviews</span>
            </div>
        </div>
        <div class="hero-visual">
            <img src="<?= e(base_url('images/hero-ai.svg')) ?>" alt="NexAI neural workflow and milestone intelligence illustration">
        </div>
    </div>
</section>

<!-- 2. Popular AI Service Categories -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Popular AI Service Categories</h2>
                <p>Explore specialized artificial intelligence capabilities offered across the NexAI network.</p>
            </div>
            <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-outline btn-sm">Browse All Categories</a>
        </div>
        <div class="grid-3">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(base_url('projects.php?category=' . urlencode($cat['service_category']))) ?>" class="card card-hover category-card">
                    <div class="icon-chip"><?= icon('cpu', 20) ?></div>
                    <h3><?= e($cat['service_category']) ?></h3>
                    <p class="text-muted text-small" style="margin:0;">
                        <?= (int) $cat['service_count'] ?> curated AI service<?= (int) $cat['service_count'] === 1 ? '' : 's' ?>
                        &middot;
                        <?= (int) $cat['project_count'] ?> active &amp; completed project<?= (int) $cat['project_count'] === 1 ? '' : 's' ?>
                    </p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. Featured Freelance Services -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Featured Freelance AI Services</h2>
                <p>Ready-to-engage engineering packages crafted by top-rated AI practitioners.</p>
            </div>
            <a href="<?= e(base_url('talent.php')) ?>" class="btn btn-outline btn-sm">View All Talent</a>
        </div>
        <div class="grid-3">
            <?php foreach ($featuredServices as $svc): ?>
                <article class="card card-hover">
                    <div class="card-header" style="border:0; padding-bottom:0; margin-bottom:0.5rem;">
                        <span class="badge badge-purple"><?= e($svc['service_category']) ?></span>
                        <span class="text-small" style="font-weight:700; color:#b45309;">
                            &#9733; <?= number_format((float) $svc['avg_rating'], 1) ?>
                        </span>
                    </div>
                    <h3 class="card-title mb-1"><?= e($svc['service_name']) ?></h3>
                    <p class="text-muted text-small"><?= e($svc['service_tagline']) ?></p>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:0.85rem; border-top:1px solid #f1f5f9;">
                        <div>
                            <strong style="font-size:0.9rem;"><?= e($svc['full_name']) ?></strong>
                            <div class="text-muted" style="font-size:0.78rem;"><?= e($svc['country']) ?> &middot; <?= (int) $svc['delivery_days'] ?>d delivery</div>
                        </div>
                        <div style="text-align:right;">
                            <div class="text-muted" style="font-size:0.74rem;">Starting at</div>
                            <strong style="color:var(--indigo-600);"><?= e(format_currency($svc['custom_rate'])) ?></strong>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Recent Open Projects -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Recent Open AI Projects</h2>
                <p>Live briefs posted by global organizations ready for freelancer proposals.</p>
            </div>
            <a href="<?= e(base_url('projects.php')) ?>" class="btn btn-primary btn-sm">Explore All Projects</a>
        </div>
        <div class="grid-3">
            <?php foreach ($recentProjects as $proj): ?>
                <article class="card card-hover" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div class="card-header" style="border:0; padding-bottom:0; margin-bottom:0.5rem;">
                            <span class="badge badge-primary"><?= e($proj['service_category']) ?></span>
                            <?= status_badge($proj['project_status']) ?>
                        </div>
                        <h3 class="card-title mb-1"><?= e($proj['project_title']) ?></h3>
                        <p class="text-muted text-small">
                            <?= e(mb_strimwidth($proj['description'], 0, 125, '...')) ?>
                        </p>
                        <?php if (!empty($projectSkillsMap[$proj['project_id']])): ?>
                            <div class="chip-list">
                                <?php foreach (array_slice($projectSkillsMap[$proj['project_id']], 0, 3) as $skillName): ?>
                                    <span class="skill-chip"><?= e($skillName) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="padding-top:0.85rem; margin-top:0.5rem; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <strong style="color:var(--navy-900);"><?= e(format_currency($proj['budget'])) ?></strong>
                            <div class="text-muted" style="font-size:0.78rem;"><?= e($proj['organisation_name']) ?> &middot; <?= (int) $proj['proposal_count'] ?> proposals</div>
                        </div>
                        <a href="<?= e(base_url('projects.php?project_id=' . (int) $proj['project_id'])) ?>" class="btn btn-outline btn-sm">Details</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. How NexAI Works -->
<section class="section section-alt">
    <div class="container">
        <div class="text-center mb-3">
            <h2>How NexAI Works</h2>
            <p class="text-muted">A structured workflow built specifically for real-world AI engineering engagements.</p>
        </div>
        <div class="grid-3">
            <div class="card step-card">
                <div class="step-num">1</div>
                <h3>Define Your AI Scope</h3>
                <p class="text-muted text-small">Clients publish detailed project briefs with target AI categories, required technical skills, budgets, and deadlines.</p>
            </div>
            <div class="card step-card">
                <div class="step-num">2</div>
                <h3>Compare Vetted Proposals</h3>
                <p class="text-muted text-small">Specialists submit tailored architecture proposals, delivery timelines, and milestone pricing for transparent comparison.</p>
            </div>
            <div class="card step-card">
                <div class="step-num">3</div>
                <h3>Track Progress &amp; Release Pay</h3>
                <p class="text-muted text-small">Accepted proposals launch tracked assignments where milestones, payments, and mutual reviews stay synchronized.</p>
            </div>
        </div>
    </div>
</section>

<!-- 6. Platform Statistics -->
<section class="section section-navy">
    <div class="container">
        <div class="stats-band">
            <div>
                <div class="stat-value"><?= $stats['freelancers'] ?>+</div>
                <div class="stat-label">Active AI Freelancers</div>
            </div>
            <div>
                <div class="stat-value"><?= $stats['projects'] ?>+</div>
                <div class="stat-label">AI Projects Managed</div>
            </div>
            <div>
                <div class="stat-value"><?= e(format_currency($stats['escrow'])) ?></div>
                <div class="stat-label">Verified Completed Payouts</div>
            </div>
            <div>
                <div class="stat-value"><?= number_format($stats['avg_rating'], 1) ?> / 5</div>
                <div class="stat-label">Average Engagement Rating</div>
            </div>
        </div>
    </div>
</section>

<!-- 7. Featured Freelancers -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Featured AI Talent</h2>
                <p>Top specialists ranked by verified project delivery and client ratings.</p>
            </div>
            <a href="<?= e(base_url('talent.php')) ?>" class="btn btn-outline btn-sm">Find AI Talent</a>
        </div>
        <div class="grid-4">
            <?php foreach ($featuredFreelancers as $fl): ?>
                <article class="card card-hover">
                    <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.85rem;">
                        <?php if (!empty($fl['profile_image'])): ?>
                            <img src="<?= e(base_url($fl['profile_image'])) ?>" alt="<?= e($fl['full_name']) ?>" class="avatar-circle">
                        <?php else: ?>
                            <div class="avatar-circle"><?= e(strtoupper(substr($fl['full_name'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div>
                            <h3 class="card-title" style="font-size:0.98rem;"><?= e($fl['full_name']) ?></h3>
                            <div class="text-muted" style="font-size:0.78rem;"><?= e($fl['country']) ?></div>
                        </div>
                    </div>
                    <p class="text-small" style="font-weight:600; color:var(--indigo-600); margin-bottom:0.45rem;">
                        <?= e($fl['professional_title'] ?: 'AI Engineer') ?>
                    </p>
                    <div class="text-small text-muted" style="display:flex; justify-content:space-between; padding-top:0.75rem; border-top:1px solid #f1f5f9;">
                        <span><strong><?= e(format_currency($fl['hourly_rate'])) ?></strong>/hr</span>
                        <span>&#9733; <?= number_format((float) $fl['avg_rating'], 1) ?> &middot; <?= (int) $fl['skill_count'] ?> skills</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 8. Testimonials -->
<section class="section section-alt">
    <div class="container">
        <div class="text-center mb-3">
            <h2>Verified Client &amp; Specialist Reviews</h2>
            <p class="text-muted">Authentic feedback recorded upon completed AI project deliveries.</p>
        </div>
        <div class="grid-3">
            <?php foreach ($testimonials as $rev): ?>
                <article class="card">
                    <div style="color:#f59e0b; font-size:0.95rem; margin-bottom:0.5rem;">
                        <?= str_repeat('&#9733;', (int) $rev['rating']) . str_repeat('&#9734;', 5 - (int) $rev['rating']) ?>
                    </div>
                    <p class="text-small" style="color:var(--navy-800);">&ldquo;<?= e($rev['comment']) ?>&rdquo;</p>
                    <div style="padding-top:0.75rem; border-top:1px solid #f1f5f9; font-size:0.82rem;">
                        <strong>
                            <?= $rev['reviewer_type'] === 'CLIENT' ? e($rev['contact_name']) . ' (' . e($rev['organisation_name']) . ')' : e($rev['freelancer_name']) ?>
                        </strong>
                        <div class="text-muted">Project: <?= e($rev['project_title']) ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
