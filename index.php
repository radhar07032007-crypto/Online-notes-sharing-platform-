<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/config/database.php';

$studentCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'"
)->fetchColumn();
$noteCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM notes WHERE status = 'approved'"
)->fetchColumn();
$subjectCount = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();

$recentNotes = $pdo->query(
    "SELECT n.id, n.title, n.file_type, n.upload_date, n.download_count,
            s.subject_name, c.course_name
     FROM notes n
     INNER JOIN subjects s ON s.id = n.subject_id
     INNER JOIN courses c ON c.id = n.course_id
     WHERE n.status = 'approved'
     ORDER BY n.upload_date DESC
     LIMIT 6"
)->fetchAll();

$pageTitle = 'Online Notes Sharing Platform';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">Study smarter together</span>
            <h1>Find and share quality study notes.</h1>
            <p>
                A simple platform for students to discover approved academic notes,
                organize study resources, and share knowledge with classmates.
            </p>
            <div class="hero-actions">
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-primary" href="<?= e(BASE_URL . (current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php')) ?>">
                        Go to Dashboard
                    </a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(BASE_URL . 'register.php') ?>">Create Student Account</a>
                    <a class="btn btn-outline" href="<?= e(BASE_URL . 'login.php') ?>">Student Login</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-panel" aria-label="Platform overview">
            <div class="hero-icon">N</div>
            <h2>Notes for every subject</h2>
            <p>Browse approved resources organized by subject, course, and semester.</p>
            <div class="mini-stats">
                <span><strong><?= $studentCount ?></strong> Students</span>
                <span><strong><?= $noteCount ?></strong> Approved notes</span>
                <span><strong><?= $subjectCount ?></strong> Subjects</span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-heading">
            <div>
                <span class="eyebrow">How it works</span>
                <h2>Simple, organized, and student-focused</h2>
            </div>
        </div>
        <div class="feature-grid">
            <article class="feature-card">
                <span class="feature-number">01</span>
                <h3>Create an account</h3>
                <p>Register with your name, email, and a secure password.</p>
            </article>
            <article class="feature-card">
                <span class="feature-number">02</span>
                <h3>Share study notes</h3>
                <p>Upload PDF, DOC, DOCX, PPT, or PPTX files for admin review.</p>
            </article>
            <article class="feature-card">
                <span class="feature-number">03</span>
                <h3>Use approved resources</h3>
                <p>Access organized, approved notes prepared by other students.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Latest resources</span>
                <h2>Recently approved notes</h2>
            </div>
        </div>
        <?php if ($recentNotes === []): ?>
            <div class="empty-state">
                <h3>No approved notes yet</h3>
                <p>Approved notes will appear here after an admin reviews them.</p>
            </div>
        <?php else: ?>
            <div class="notes-grid">
                <?php foreach ($recentNotes as $note): ?>
                    <article class="note-card">
                        <span class="file-badge"><?= e(strtoupper($note['file_type'])) ?></span>
                        <h3><?= e($note['title']) ?></h3>
                        <p><?= e($note['subject_name']) ?> · <?= e($note['course_name']) ?></p>
                        <div class="note-meta">
                            <span><?= e(date('d M Y', strtotime($note['upload_date']))) ?></span>
                            <span><?= (int) $note['download_count'] ?> downloads</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
