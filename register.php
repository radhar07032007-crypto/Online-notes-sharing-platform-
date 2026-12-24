<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/config/database.php';

if (is_logged_in()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$errors = [];
$values = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $values['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($values['full_name'] === '' || strlen($values['full_name']) > 100) {
        $errors[] = 'Enter a valid full name (maximum 100 characters).';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    if ($errors === []) {
        $statement = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $values['email']]);
        if ($statement->fetch() !== false) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $statement = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, role, status)
                 VALUES (:full_name, :email, :password_hash, 'student', 'active')"
            );
            $statement->execute([
                'full_name' => $values['full_name'],
                'email' => $values['email'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            login_user([
                'id' => (int) $pdo->lastInsertId(),
                'full_name' => $values['full_name'],
                'email' => $values['email'],
                'role' => 'student',
            ]);
            redirect('student/dashboard.php');
        }
    }
}

$pageTitle = 'Student Registration';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-page">
    <div class="auth-layout">
        <div class="form-card">
            <h1>Create student account</h1>
            <p>Register to access your student dashboard.</p>
            <?php if ($errors !== []): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="post" action="<?= e(BASE_URL . 'register.php') ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <label for="full_name">Full name</label>
                    <input id="full_name" name="full_name" type="text" maxlength="100" required
                           value="<?= e($values['full_name']) ?>" autocomplete="name">
                </div>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" maxlength="150" required
                           value="<?= e($values['email']) ?>" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm password</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="8" required autocomplete="new-password">
                </div>
                <button class="btn btn-primary" type="submit">Create account</button>
            </form>
            <p class="form-footer">Already registered? <a href="<?= e(BASE_URL . 'login.php') ?>">Student login</a></p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
