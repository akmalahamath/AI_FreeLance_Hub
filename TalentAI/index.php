<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'TalentAI – AI Projects and Services Freelancing Platform';

// Live platform statistics
$stats = [
    'freelancers' => (int)$pdo->query("SELECT COUNT(*) FROM Freelancer")->fetchColumn(),
    'clients'     => (int)$pdo->query("SELECT COUNT(*) FROM Client")->fetchColumn(),
    'projects'    => (int)$pdo->query("SELECT COUNT(*) FROM Project")->fetchColumn(),
    'services'    => (int)$pdo->query("SELECT COUNT(*) FROM Service")->fetchColumn(),
    'assignments' => (int)$pdo->query("SELECT COUNT(*) FROM Assignment")->fetchColumn(),
    'paid_total'  => (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE payment_status = 'Completed'")->fetchColumn(),
];

// AI Service categories
$categories = $pdo->query("
    SELECT service_category, COUNT(*) AS service_count
    FROM Service
    GROUP BY service_category
    ORDER BY service_count DESC, service_category ASC
")->fetchAll();

// Featured services (6)
$featuredServices = $pdo->query("
    SELECT s.service_id, s.service_name, s.service_category, s.description,
           COUNT(DISTINCT fs.freelancer_id) AS specialist_count
    FROM Service s
    LEFT JOIN FreelancerService fs ON s.service_id = fs.service_id
    GROUP BY s.service_id, s.service_name, s.service_category, s.description
    ORDER BY specialist_count DESC, s.service_id ASC
    LIMIT 6
")->fetchAll();

// Recent open/active projects (6)
$recentProjects = $pdo->query("
    SELECT p.project_id, p.project_title, p.description, p.budget, p.deadline, p.project_status,
           c.organisation_name, s.service_name, s.service_category,
           fn_project_proposal_count(p.project_id) AS proposal_count
    FROM Project p
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Service s ON p.service_id = s.service_id
    ORDER BY FIELD(p.project_status, 'Open', 'In Progress', 'Completed', 'Cancelled'), p.project_id DESC
    LIMIT 6
")->fetchAll();

$projectSkillsMap = [];
if (!empty($recentProjects)) {
    $ids = array_column($recentProjects, 'project_id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtSkills = $pdo->prepare("
        SELECT ps.project_id, sk.skill_name
        FROM ProjectSkill ps
        INNER JOIN Skill sk ON ps.skill_id = sk.skill_id
        WHERE ps.project_id IN ($placeholders)
    ");
    $stmtSkills->execute($ids);
    foreach ($stmtSkills->fetchAll() as $row) {
        $projectSkillsMap[$row['project_id']][] = $row['skill_name'];
    }
}

// Featured freelancers (4)
$featuredFreelancers = $pdo->query("
    SELECT f.freelancer_id, f.full_name, f.country, f.hourly_rate,
           fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
           COUNT(DISTINCT fs.skill_id) AS skill_count
    FROM Freelancer f
    LEFT JOIN FreelancerSkill fs ON f.freelancer_id = fs.freelancer_id
    GROUP BY f.freelancer_id, f.full_name, f.country, f.hourly_rate
    ORDER BY avg_rating DESC, skill_count DESC, f.freelancer_id ASC
    LIMIT 4
")->fetchAll();

// Testimonials from actual Review records (participants resolved via Assignment -> Proposal -> Project)
$testimonials = $pdo->query("
    SELECT r.review_id, r.rating, r.comment, r.reviewer_type, r.review_date,
           c.organisation_name, c.contact_name,
           f.full_name AS freelancer_name,
           p.project_title
    FROM Review r
    INNER JOIN Assignment a ON r.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Client c ON p.client_id = c.client_id
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    WHERE r.rating >= 4
    ORDER BY r.rating DESC, r.review_id DESC
    LIMIT 3
")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- 2. Hero Section -->
<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <h1 class="hero-title">Build Production <span>Artificial Intelligence</span> with Verified Specialists</h1>
            <p class="hero-subtitle">
                TalentAI connects ambitious organizations with elite Machine Learning, Deep Learning, NLP, Computer Vision, and Generative AI freelancers—backed by structured proposals, milestone assignments, and verified project reviews.
            </p>
            <div class="hero-cta">
                <?php if (is_logged_in()): ?>
                    <a href="<?= e(url(role_dashboard_path(current_user_role()))) ?>" class="btn btn-primary btn-lg">Go to My Dashboard</a>
                <?php else: ?>
                    <a href="<?= e(url('register.php?role=client')) ?>" class="btn btn-primary btn-lg">Hire AI Talent</a>
                    <a href="<?= e(url('register.php?role=freelancer')) ?>" class="btn btn-outline btn-lg">Join as AI Specialist</a>
                <?php endif; ?>
                <a href="<?= e(url('projects.php')) ?>" class="btn btn-outline btn-lg">Explore Projects</a>
            </div>
            <div class="hero-highlights">
                <div><strong><?= $stats['freelancers'] ?>+</strong> Verified AI Specialists</div>
                <div><strong><?= $stats['projects'] ?>+</strong> AI Projects Published</div>
                <div><strong><?= format_money($stats['paid_total']) ?></strong> Settled Milestones</div>
            </div>
        </div>
        <div class="hero-visual-card">
            <img src="<?= e(url('assets/images/hero-network.jpg')) ?>" alt="Global AI Talent Network Connecting Organizations and Specialists Worldwide">
            <div class="hero-visual-caption">
                <span>Global AI Collaboration Network</span>
                <span>Verified Talent &middot; Worldwide</span>
            </div>
        </div>
    </div>
</section>

<!-- 3. Platform Introduction -->
<section class="section section-white">
    <div class="container">
        <div class="section-header centered">
            <div class="section-kicker">Why TalentAI</div>
            <h2 class="section-title">Purpose-Built for Complex AI Delivery</h2>
            <p class="section-lead">
                Unlike generic gig boards, TalentAI models every stage of an AI engagement—from curated AI skill taxonomies and specialized service catalogs to structured proposals, single-source assignments, payment tracking, and mutual participant reviews.
            </p>
        </div>
        <div class="grid-3">
            <div class="card">
                <h3 class="card-title">Verified AI Taxonomy</h3>
                <p class="card-text">Every project maps directly to an administrator-curated AI service and required technical skills such as PyTorch, YOLOv8, LangChain, and MLOps.</p>
            </div>
            <div class="card">
                <h3 class="card-title">Transactional Assignments</h3>
                <p class="card-text">Accepted proposals atomically create dedicated project assignments, preventing duplicate awards and maintaining full auditability across milestones.</p>
            </div>
            <div class="card">
                <h3 class="card-title">Transparent Payments &amp; Reviews</h3>
                <p class="card-text">Track confirmed milestone disbursements and read authentic two-way reviews tied directly to completed project assignments.</p>
            </div>
        </div>
    </div>
</section>

<!-- 4. AI Service Categories -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-kicker">Core Domains</div>
                <h2 class="section-title">AI Service Categories</h2>
            </div>
            <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-dark">View All Services</a>
        </div>
        <div class="grid-3">
            <?php
            $icons = [
                'Machine Learning' => 'ML',
                'Deep Learning' => 'DL',
                'Natural Language Processing' => 'NLP',
                'Computer Vision' => 'CV',
                'Generative AI' => 'GEN',
                'Data Analytics' => 'DA',
            ];
            foreach ($categories as $cat):
                $code = $icons[$cat['service_category']] ?? 'AI';
            ?>
                <a href="<?= e(url('services.php?category=' . urlencode($cat['service_category']))) ?>" class="category-card">
                    <div class="category-icon"><?= e($code) ?></div>
                    <h3 class="card-title"><?= e($cat['service_category']) ?></h3>
                    <p class="card-text"><?= (int)$cat['service_count'] ?> specialized AI service offerings ready for immediate engagement.</p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. Featured Services -->
<section class="section section-white">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-kicker">Catalog Highlights</div>
                <h2 class="section-title">Featured AI Services</h2>
            </div>
            <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-dark">Browse Service Catalog</a>
        </div>
        <div class="grid-3">
            <?php foreach ($featuredServices as $svc): ?>
                <div class="card">
                    <div class="card-header-row">
                        <span class="badge badge-purple"><?= e($svc['service_category']) ?></span>
                        <span class="text-muted" style="font-size:0.82rem;"><?= (int)$svc['specialist_count'] ?> specialists</span>
                    </div>
                    <h3 class="card-title"><?= e($svc['service_name']) ?></h3>
                    <p class="card-text"><?= e($svc['description']) ?></p>
                    <div class="card-meta">
                        <a href="<?= e(url('projects.php?service=' . (int)$svc['service_id'])) ?>">Find related projects &rarr;</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Recent Projects -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-kicker">Live Marketplace</div>
                <h2 class="section-title">Recent AI Projects</h2>
            </div>
            <a href="<?= e(url('projects.php')) ?>" class="btn btn-outline-dark">Browse All Projects</a>
        </div>
        <div class="grid-3">
            <?php foreach ($recentProjects as $proj): ?>
                <div class="card">
                    <div class="card-header-row">
                        <span class="badge <?= e(status_badge_class($proj['project_status'])) ?>"><?= e($proj['project_status']) ?></span>
                        <strong><?= e(format_money($proj['budget'])) ?></strong>
                    </div>
                    <h3 class="card-title"><?= e($proj['project_title']) ?></h3>
                    <p class="card-text"><?= e(mb_strimwidth($proj['description'], 0, 125, '...')) ?></p>
                    <?php if (!empty($projectSkillsMap[$proj['project_id']])): ?>
                        <div class="tag-list">
                            <?php foreach ($projectSkillsMap[$proj['project_id']] as $skName): ?>
                                <span class="tag"><?= e($skName) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="card-meta">
                        <span><?= e($proj['organisation_name']) ?></span>
                        <span><?= (int)$proj['proposal_count'] ?> proposals &middot; Due <?= e(format_date($proj['deadline'])) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 7. How TalentAI Works -->
<section class="section section-navy">
    <div class="container">
        <div class="section-header centered">
            <div class="section-kicker">Workflow</div>
            <h2 class="section-title">How TalentAI Works</h2>
            <p class="section-lead">From project scoping to verified delivery in four structured steps.</p>
        </div>
        <div class="grid-4">
            <div class="step-card">
                <div class="step-number">1</div>
                <h3>Define Your AI Scope</h3>
                <p>Clients select an AI service category, specify required technical skills, and set a target budget and deadline.</p>
            </div>
            <div class="step-card">
                <div class="step-number">2</div>
                <h3>Compare Tailored Proposals</h3>
                <p>Qualified AI freelancers review project specifications and submit structured technical proposals and pricing.</p>
            </div>
            <div class="step-card">
                <div class="step-number">3</div>
                <h3>Assign &amp; Track Milestones</h3>
                <p>Accepting a proposal atomically creates a project assignment and tracks delivery status and payment records.</p>
            </div>
            <div class="step-card">
                <div class="step-number">4</div>
                <h3>Confirm &amp; Review</h3>
                <p>Once deliverables pass review, clients record milestone payments and both parties publish verified project reviews.</p>
            </div>
        </div>
    </div>
</section>

<!-- 8. Featured Freelancers -->
<section class="section section-white">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-kicker">Top Talent</div>
                <h2 class="section-title">Featured AI Freelancers</h2>
            </div>
            <a href="<?= e(url('register.php?role=freelancer')) ?>" class="btn btn-primary btn-sm">Apply as Freelancer</a>
        </div>
        <div class="grid-4">
            <?php foreach ($featuredFreelancers as $fl): ?>
                <div class="card">
                    <div class="freelancer-header">
                        <img src="<?= e(get_profile_image_url('freelancer', (int)$fl['freelancer_id'])) ?>" alt="<?= e($fl['full_name']) ?>" class="avatar-md">
                        <div>
                            <h3 class="card-title" style="margin-bottom:2px;"><?= e($fl['full_name']) ?></h3>
                            <span class="text-muted" style="font-size:0.84rem;"><?= e($fl['country']) ?></span>
                        </div>
                    </div>
                    <div class="mb-2">
                        <?= render_stars($fl['avg_rating'] > 0 ? $fl['avg_rating'] : 5) ?>
                        <span class="text-muted" style="font-size:0.8rem;">
                            <?= $fl['avg_rating'] > 0 ? number_format((float)$fl['avg_rating'], 1) . ' / 5.0' : 'New Specialist' ?>
                        </span>
                    </div>
                    <div class="card-meta" style="margin-top:auto;">
                        <span><strong><?= e(format_money($fl['hourly_rate'])) ?></strong>/hr</span>
                        <span><?= (int)$fl['skill_count'] ?> verified skills</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 9. Platform Statistics -->
<section class="stats-band">
    <div class="container stats-grid">
        <div>
            <div class="stat-item-value"><?= $stats['freelancers'] ?></div>
            <div class="stat-item-label">Registered AI Specialists</div>
        </div>
        <div>
            <div class="stat-item-value"><?= $stats['clients'] ?></div>
            <div class="stat-item-label">Partner Organizations</div>
        </div>
        <div>
            <div class="stat-item-value"><?= $stats['projects'] ?></div>
            <div class="stat-item-label">Published AI Projects</div>
        </div>
        <div>
            <div class="stat-item-value"><?= e(format_money($stats['paid_total'])) ?></div>
            <div class="stat-item-label">Completed Milestone Volume</div>
        </div>
    </div>
</section>

<!-- 10. Testimonials -->
<section class="section">
    <div class="container">
        <div class="section-header centered">
            <div class="section-kicker">Verified Outcomes</div>
            <h2 class="section-title">What Clients &amp; Specialists Say</h2>
            <p class="section-lead">Real feedback captured directly from completed project assignments in our database.</p>
        </div>
        <div class="grid-3">
            <?php foreach ($testimonials as $rev): ?>
                <div class="card">
                    <div class="card-header-row">
                        <span class="badge badge-info"><?= e($rev['reviewer_type']) ?> Review</span>
                        <?= render_stars($rev['rating']) ?>
                    </div>
                    <p class="card-text" style="font-style:italic;">"<?= e($rev['comment']) ?>"</p>
                    <div class="card-meta">
                        <strong>
                            <?= $rev['reviewer_type'] === 'Client' ? e($rev['contact_name'] . ' · ' . $rev['organisation_name']) : e($rev['freelancer_name']) ?>
                        </strong>
                        <span><?= e($rev['project_title']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
