<?php
declare(strict_types=1);

$user = current_user();
?>
<header class="site-header">
    <div class="container navbar">
        <a class="brand" href="<?= e(BASE_URL) ?>" aria-label="Online Notes Sharing home">
            <span class="brand-mark">N</span>
            <span>Online Notes</span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-navigation">
            <span></span><span></span><span></span>
            <span class="sr-only">Toggle navigation</span>
        </button>
        <nav id="main-navigation" class="nav-links" aria-label="Main navigation">
            <a href="<?= e(BASE_URL) ?>">Home</a>
            <?php if ($user === null): ?>
                <a href="<?= e(BASE_URL . 'login.php') ?>">Student Login</a>
                <a class="nav-button" href="<?= e(BASE_URL . 'register.php') ?>">Register</a>
                <a href="<?= e(BASE_URL . 'admin/login.php') ?>">Admin Login</a>
            <?php elseif ($user['role'] === 'admin'): ?>
                <a href="<?= e(BASE_URL . 'admin/dashboard.php') ?>">Admin Dashboard</a>
                <a href="<?= e(BASE_URL . 'logout.php') ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(BASE_URL . 'student/dashboard.php') ?>">Dashboard</a>
                <a href="<?= e(BASE_URL . 'logout.php') ?>">Logout</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
