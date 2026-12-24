<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/config/database.php';

if (is_logged_in()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter a valid email and password.';
        } else {
            $statement = $pdo->prepare(
                "SELECT id, full_name, email, password_hash, role
                 FROM users
                 WHERE email = :email AND role = 'student' AND status = 'active'
                 LIMIT 1"
            );
            $statement->execute(['email' => $email]);
            $user = $statement->fetch();

            if ($user === false || !password_verify($password, $user['password_hash'])) {
                $error = 'Incorrect email or password.';
            } else {
                login_user($user);
                redirect('student/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Student Login';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-page">
    <div class="auth-layout">
        <div class="form-card">
            <h1>Student login</h1>
            <p>Sign in to access your dashboard.</p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= e(BASE_URL . 'login.php') ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" maxlength="150" required
                           value="<?= e($email) ?>" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary" type="submit">Login</button>
            </form>
            <p class="form-footer">
                New student? <a href="<?= e(BASE_URL . 'register.php') ?>">Create an account</a><br>
                <a href="<?= e(BASE_URL . 'admin/login.php') ?>">Administrator login</a>
            </p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
