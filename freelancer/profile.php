<?php
/**
 * NexAI Freelancer Profile, Skills & Services Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('FREELANCER');
$pdo = get_db_connection();
$freelancerId = current_user()['id'];

$stmt = $pdo->prepare("SELECT * FROM Freelancer WHERE freelancer_id = ?");
$stmt->execute([$freelancerId]);
$profile = $stmt->fetch();

$allSkills = $pdo->query("SELECT skill_id, skill_name, skill_category FROM Skill ORDER BY skill_category, skill_name")->fetchAll();
$allServices = $pdo->query("SELECT service_id, service_name, service_category FROM Service ORDER BY service_category, service_name")->fetchAll();

$mySkillsStmt = $pdo->prepare("
    SELECT fs.*, s.skill_name, s.skill_category
      FROM FreelancerSkill fs
      JOIN Skill s ON fs.skill_id = s.skill_id
     WHERE fs.freelancer_id = ?
     ORDER BY s.skill_name
");
$mySkillsStmt->execute([$freelancerId]);
$mySkills = $mySkillsStmt->fetchAll();

$myServicesStmt = $pdo->prepare("
    SELECT fsv.*, sv.service_name, sv.service_category
      FROM FreelancerService fsv
      JOIN Service sv ON fsv.service_id = sv.service_id
     WHERE fsv.freelancer_id = ?
     ORDER BY sv.service_name
");
$myServicesStmt->execute([$freelancerId]);
$myServices = $myServicesStmt->fetchAll();

$countries = get_country_list();
$pageTitle = 'Freelancer Profile & AI Skills';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>Profile, AI Skills &amp; Services</h1>
                <p>Keep your specialist bio, hourly rate, verified skills, and AI service offerings up to date.</p>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h2 class="card-title">Professional Profile</h2>
                <?= status_badge($profile['availability_status']) ?>
            </div>
            <form action="<?= e(base_url('actions/freelancer_action.php')) ?>" method="POST" enctype="multipart/form-data" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div style="display:flex; align-items:center; gap:1.25rem; margin-bottom:1.25rem;">
                    <?php if (!empty($profile['profile_image'])): ?>
                        <img src="<?= e(base_url($profile['profile_image'])) ?>" alt="<?= e($profile['full_name']) ?>" class="avatar-circle avatar-lg">
                    <?php else: ?>
                        <div class="avatar-circle avatar-lg"><?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?></div>
                    <?php endif; ?>
                    <div>
                        <label class="form-label" for="profile_image">Profile Photo (JPG, PNG, WEBP &middot; max 2MB)</label>
                        <input type="file" id="profile_image" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($profile['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="professional_title">Professional Title</label>
                        <input type="text" id="professional_title" name="professional_title" class="form-control" value="<?= e($profile['professional_title']) ?>" placeholder="e.g. Senior NLP & RAG Architect">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="country">Country</label>
                        <select id="country" name="country" class="form-select" required>
                            <?php foreach ($countries as $c): ?>
                                <option value="<?= e($c) ?>" <?= $profile['country'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="hourly_rate">Hourly Rate (USD)</label>
                        <input type="number" id="hourly_rate" name="hourly_rate" class="form-control" min="0" step="0.01" required value="<?= e((string) $profile['hourly_rate']) ?>">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" class="form-control" value="<?= e($profile['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="availability_status">Availability Status</label>
                        <select id="availability_status" name="availability_status" class="form-select">
                            <?php foreach (['AVAILABLE', 'BUSY', 'UNAVAILABLE'] as $av): ?>
                                <option value="<?= e($av) ?>" <?= $profile['availability_status'] === $av ? 'selected' : '' ?>><?= e(ucfirst(strtolower($av))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="portfolio_url">GitHub / Portfolio URL</label>
                    <input type="url" id="portfolio_url" name="portfolio_url" class="form-control" value="<?= e($profile['portfolio_url']) ?>" placeholder="https://github.com/yourhandle">
                </div>

                <div class="form-group">
                    <label class="form-label" for="bio">AI Engineering Bio</label>
                    <textarea id="bio" name="bio" class="form-textarea" rows="4" placeholder="Describe your model architectures, deployments, and domain expertise..."><?= e($profile['bio']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>
        </div>

        <div class="grid-2">
            <!-- Skills Manager -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My AI Skills</h2>
                    <span class="badge badge-primary"><?= count($mySkills) ?> listed</span>
                </div>
                <form action="<?= e(base_url('actions/freelancer_action.php')) ?>" method="POST" class="mb-2" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_skill">
                    <div class="form-group">
                        <label class="form-label" for="skill_id">Select AI Skill</label>
                        <select id="skill_id" name="skill_id" class="form-select" required>
                            <option value="">Choose a skill...</option>
                            <?php foreach ($allSkills as $sk): ?>
                                <option value="<?= (int) $sk['skill_id'] ?>"><?= e($sk['skill_name']) ?> (<?= e($sk['skill_category']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="proficiency_level">Proficiency</label>
                            <select id="proficiency_level" name="proficiency_level" class="form-select">
                                <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'Expert'] as $lvl): ?>
                                    <option value="<?= e($lvl) ?>"><?= e($lvl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="years_experience">Years Experience</label>
                            <input type="number" id="years_experience" name="years_experience" class="form-control" min="0" step="0.5" value="2.0" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Add / Update Skill</button>
                </form>

                <?php if (empty($mySkills)): ?>
                    <p class="text-muted text-small">No AI skills added yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Skill</th><th>Level</th><th>Exp</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($mySkills as $ms): ?>
                                <tr>
                                    <td><strong><?= e($ms['skill_name']) ?></strong><br><small class="text-muted"><?= e($ms['skill_category']) ?></small></td>
                                    <td><span class="badge badge-primary"><?= e($ms['proficiency_level']) ?></span></td>
                                    <td><?= e((string) $ms['years_experience']) ?> yrs</td>
                                    <td>
                                        <form action="<?= e(base_url('actions/freelancer_action.php')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_skill">
                                            <input type="hidden" name="skill_id" value="<?= (int) $ms['skill_id'] ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Remove this skill from your profile?">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Services Manager -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My AI Services</h2>
                    <span class="badge badge-purple"><?= count($myServices) ?> listed</span>
                </div>
                <form action="<?= e(base_url('actions/freelancer_action.php')) ?>" method="POST" class="mb-2" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_service">
                    <div class="form-group">
                        <label class="form-label" for="service_id">AI Service</label>
                        <select id="service_id" name="service_id" class="form-select" required>
                            <option value="">Choose a service...</option>
                            <?php foreach ($allServices as $sv): ?>
                                <option value="<?= (int) $sv['service_id'] ?>"><?= e($sv['service_name']) ?> (<?= e($sv['service_category']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="custom_rate">Package Rate ($)</label>
                            <input type="number" id="custom_rate" name="custom_rate" class="form-control" min="0" step="10" value="1500" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="delivery_days">Delivery (Days)</label>
                            <input type="number" id="delivery_days" name="delivery_days" class="form-control" min="1" value="14" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="service_tagline">Service Summary</label>
                        <input type="text" id="service_tagline" name="service_tagline" class="form-control" placeholder="e.g. Production RAG pipeline with FastAPI & evaluation suite">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Add / Update Service</button>
                </form>

                <?php if (empty($myServices)): ?>
                    <p class="text-muted text-small">No AI services added yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Service</th><th>Rate</th><th>Days</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($myServices as $msv): ?>
                                <tr>
                                    <td><strong><?= e($msv['service_name']) ?></strong><br><small class="text-muted"><?= e($msv['service_tagline']) ?></small></td>
                                    <td><?= e(format_currency($msv['custom_rate'])) ?></td>
                                    <td><?= (int) $msv['delivery_days'] ?>d</td>
                                    <td>
                                        <form action="<?= e(base_url('actions/freelancer_action.php')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_service">
                                            <input type="hidden" name="service_id" value="<?= (int) $msv['service_id'] ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Remove this service offering?">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
