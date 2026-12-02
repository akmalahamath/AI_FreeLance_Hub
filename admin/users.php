<?php
/**
 * NexAI Admin User Accounts Management (Freelancers & Clients)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');
$pdo = get_db_connection();

$freelancers = $pdo->query("SELECT * FROM vw_freelancer_summary ORDER BY freelancer_id DESC")->fetchAll();
$clients = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM Project pr WHERE pr.client_id = c.client_id) AS project_count,
           (SELECT COALESCE(SUM(pay.amount), 0)
              FROM Payment pay
              JOIN Assignment a ON pay.assignment_id = a.assignment_id
              JOIN Project pr ON a.project_id = pr.project_id
             WHERE pr.client_id = c.client_id AND pay.payment_status = 'COMPLETED') AS total_spent
      FROM Client c
     ORDER BY c.client_id DESC
")->fetchAll();

$pageTitle = 'Manage Users';
$isDashboard = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <section class="dashboard-content" data-tab-group>
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="page-head">
            <div>
                <h1>User Accounts Management</h1>
                <p>Monitor and moderate registered AI Freelancers and Client organizations.</p>
            </div>
            <input type="search" class="form-control" style="max-width:260px;" placeholder="Search users by name or email..." data-live-filter=".user-row">
        </div>

        <div class="tab-bar">
            <button type="button" class="tab-btn active" data-tab-target="tab-freelancers">Freelancers (<?= count($freelancers) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="tab-clients">Clients (<?= count($clients) ?>)</button>
        </div>

        <div id="tab-freelancers" class="tab-panel active card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Freelancer</th>
                            <th>Country</th>
                            <th>Rate</th>
                            <th>Skills / Jobs</th>
                            <th>Earned</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($freelancers as $fl): ?>
                        <tr class="user-row">
                            <td>
                                <strong><?= e($fl['full_name']) ?></strong>
                                <div class="text-muted text-small"><?= e($fl['email']) ?></div>
                            </td>
                            <td><?= e($fl['country']) ?></td>
                            <td><?= e(format_currency($fl['hourly_rate'])) ?>/hr</td>
                            <td class="text-small"><?= (int) $fl['skill_count'] ?> skills &middot; <?= (int) $fl['completed_assignments'] ?> done</td>
                            <td><?= e(format_currency($fl['total_earnings'])) ?></td>
                            <td>&#9733; <?= number_format((float) $fl['avg_rating'], 1) ?></td>
                            <td><?= status_badge($fl['account_status']) ?></td>
                            <td>
                                <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_freelancer_status">
                                    <input type="hidden" name="freelancer_id" value="<?= (int) $fl['freelancer_id'] ?>">
                                    <?php if ($fl['account_status'] === 'ACTIVE'): ?>
                                        <input type="hidden" name="account_status" value="SUSPENDED">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend this freelancer account?">Suspend</button>
                                    <?php else: ?>
                                        <input type="hidden" name="account_status" value="ACTIVE">
                                        <button type="submit" class="btn btn-success btn-sm">Activate</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-clients" class="tab-panel card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Organisation</th>
                            <th>Contact</th>
                            <th>Country</th>
                            <th>Type</th>
                            <th>Projects</th>
                            <th>Total Spent</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clients as $cl): ?>
                        <tr class="user-row">
                            <td>
                                <strong><?= e($cl['organisation_name']) ?></strong>
                                <div class="text-muted text-small"><?= e($cl['email']) ?></div>
                            </td>
                            <td><?= e($cl['contact_name']) ?></td>
                            <td><?= e($cl['country']) ?></td>
                            <td class="text-small"><?= e($cl['client_type']) ?></td>
                            <td><?= (int) $cl['project_count'] ?></td>
                            <td><?= e(format_currency($cl['total_spent'])) ?></td>
                            <td><?= status_badge($cl['account_status']) ?></td>
                            <td>
                                <form action="<?= e(base_url('actions/admin_action.php')) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_client_status">
                                    <input type="hidden" name="client_id" value="<?= (int) $cl['client_id'] ?>">
                                    <?php if ($cl['account_status'] === 'ACTIVE'): ?>
                                        <input type="hidden" name="account_status" value="SUSPENDED">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend this client account?">Suspend</button>
                                    <?php else: ?>
                                        <input type="hidden" name="account_status" value="ACTIVE">
                                        <button type="submit" class="btn btn-success btn-sm">Activate</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
