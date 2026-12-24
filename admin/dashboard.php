<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin');
$pdo = require __DIR__ . '/../config/database.php';

$studentCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();
$noteCount = (int) $pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn();
$pendingCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM notes WHERE status = 'pending'"
)->fetchColumn();
$approvedCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM notes WHERE status = 'approved'"
)->fetchColumn();
$downloadCount = (int) $pdo->query('SELECT COALESCE(SUM(download_count), 0) FROM notes')->fetchColumn();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="dashboard-page">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <span class="eyebrow">Administration</span>
                <h1>Welcome, <?= e($user['full_name']) ?></h1>
                <p>Review platform activity and account statistics.</p>
            </div>
            <a class="btn btn-outline" href="<?= e(BASE_URL . 'logout.php') ?>">Secure Logout</a>
        </div>

        <div class="stats-grid">
            <article class="stat-card">
                <span>Registered students</span>
                <strong><?= $studentCount ?></strong>
            </article>
            <article class="stat-card">
                <span>Total uploaded notes</span>
                <strong><?= $noteCount ?></strong>
            </article>
            <article class="stat-card">
                <span>Pending approvals</span>
                <strong><?= $pendingCount ?></strong>
            </article>
            <article class="stat-card">
                <span>Approved notes</span>
                <strong><?= $approvedCount ?></strong>
            </article>
            <article class="stat-card">
                <span>Total downloads</span>
                <strong><?= $downloadCount ?></strong>
            </article>
        </div>

        <div class="dashboard-grid">
            <article class="dashboard-card">
                <h3>Student accounts</h3>
                <p>Student registrations are stored in the users table with the student role.</p>
            </article>
            <article class="dashboard-card">
                <h3>Notes moderation</h3>
                <p>Uploaded notes can be reviewed using their pending, approved, or rejected status.</p>
            </article>
            <article class="dashboard-card">
                <h3>Subjects and courses</h3>
                <p>Subjects and courses are stored in their own normalized database tables.</p>
            </article>
            <article class="dashboard-card">
                <h3>Platform activity</h3>
                <p>Download totals and note activity are read directly from MySQL.</p>
            </article>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
