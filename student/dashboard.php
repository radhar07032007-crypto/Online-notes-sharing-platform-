<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = require __DIR__ . '/../config/database.php';

$statement = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_notes,
        SUM(status = 'approved') AS approved_notes,
        SUM(status = 'pending') AS pending_notes,
        SUM(status = 'rejected') AS rejected_notes,
        COALESCE(SUM(download_count), 0) AS download_count
     FROM notes
     WHERE user_id = :user_id"
);
$statement->execute(['user_id' => $user['id']]);
$stats = $statement->fetch();

$statement = $pdo->prepare(
    "SELECT n.id, n.title, n.file_type, n.status, n.upload_date,
            s.subject_name, c.course_name
     FROM notes n
     INNER JOIN subjects s ON s.id = n.subject_id
     INNER JOIN courses c ON c.id = n.course_id
     WHERE n.user_id = :user_id
     ORDER BY n.upload_date DESC
     LIMIT 5"
);
$statement->execute(['user_id' => $user['id']]);
$uploads = $statement->fetchAll();

$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Student Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="dashboard-page">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <span class="eyebrow">Student Dashboard</span>
                <h1>Welcome, <?= e($user['full_name']) ?></h1>
                <p>View your notes activity and account summary.</p>
            </div>
            <div class="dashboard-actions">
                <a class="btn btn-primary" href="<?= e(BASE_URL . 'student/upload.php') ?>">Upload Notes</a>
                <a class="btn btn-outline" href="<?= e(BASE_URL . 'logout.php') ?>">Secure Logout</a>
            </div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="alert alert-error"><?= e($flashError) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <article class="stat-card">
                <span>Total uploads</span>
                <strong><?= (int) $stats['total_notes'] ?></strong>
            </article>
            <article class="stat-card">
                <span>Approved</span>
                <strong><?= (int) $stats['approved_notes'] ?></strong>
            </article>
            <article class="stat-card">
                <span>Pending review</span>
                <strong><?= (int) $stats['pending_notes'] ?></strong>
            </article>
            <article class="stat-card">
                <span>Rejected</span>
                <strong><?= (int) $stats['rejected_notes'] ?></strong>
            </article>
            <article class="stat-card">
                <span>Downloads</span>
                <strong><?= (int) $stats['download_count'] ?></strong>
            </article>
        </div>

        <div class="section-heading">
            <div>
                <span class="eyebrow">Your uploads</span>
                <h2>Recent notes</h2>
            </div>
        </div>

        <?php if ($uploads === []): ?>
            <div class="empty-state">
                <h3>No uploads yet</h3>
                <p>Use the Upload Notes button to add your first PDF.</p>
            </div>
        <?php else: ?>
            <div class="notes-grid">
                <?php foreach ($uploads as $note): ?>
                    <article class="note-card">
                        <span class="file-badge"><?= e(strtoupper($note['file_type'])) ?></span>
                        <h3><?= e($note['title']) ?></h3>
                        <p><?= e($note['subject_name']) ?> · <?= e($note['course_name']) ?></p>
                        <div class="note-meta">
                            <span><?= e(ucfirst($note['status'])) ?></span>
                            <span><?= e(date('d M Y', strtotime($note['upload_date']))) ?></span>
                        </div>
                        <div class="note-actions">
                            <a class="btn btn-outline note-download"
                               href="<?= e(BASE_URL . 'student/download.php?id=' . (int) $note['id']) ?>">
                                Download PDF
                            </a>
                            <form class="delete-note-form" method="post"
                                  action="<?= e(BASE_URL . 'student/delete.php') ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                                <button class="btn btn-danger" type="submit">Delete PDF</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
