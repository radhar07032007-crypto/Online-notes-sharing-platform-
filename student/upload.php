<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = require __DIR__ . '/../config/database.php';

const MAX_PDF_SIZE = 10 * 1024 * 1024;

$errors = [];
$values = [
    'title' => '',
    'subject_id' => '',
    'course_id' => '',
    'semester' => '',
    'description' => '',
];

$subjects = $pdo->query(
    'SELECT id, subject_name FROM subjects ORDER BY subject_name'
)->fetchAll();
$courses = $pdo->query(
    'SELECT id, course_name FROM courses ORDER BY course_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    $values['title'] = trim((string) ($_POST['title'] ?? ''));
    $values['subject_id'] = (int) ($_POST['subject_id'] ?? 0);
    $values['course_id'] = (int) ($_POST['course_id'] ?? 0);
    $values['semester'] = trim((string) ($_POST['semester'] ?? ''));
    $values['description'] = trim((string) ($_POST['description'] ?? ''));

    if ($values['title'] === '' || mb_strlen($values['title']) > 150) {
        $errors[] = 'Enter a note title with at most 150 characters.';
    }
    if ($values['subject_id'] <= 0) {
        $errors[] = 'Select a subject.';
    }
    if ($values['course_id'] <= 0) {
        $errors[] = 'Select a course.';
    }
    if ($values['semester'] === '' || mb_strlen($values['semester']) > 20) {
        $errors[] = 'Enter a semester with at most 20 characters.';
    }
    if ($values['description'] === '' || mb_strlen($values['description']) > 5000) {
        $errors[] = 'Enter a description with at most 5000 characters.';
    }

    $subjectExists = false;
    $courseExists = false;
    if ($values['subject_id'] > 0) {
        $statement = $pdo->prepare('SELECT 1 FROM subjects WHERE id = :id');
        $statement->execute(['id' => $values['subject_id']]);
        $subjectExists = $statement->fetchColumn() !== false;
    }
    if ($values['course_id'] > 0) {
        $statement = $pdo->prepare('SELECT 1 FROM courses WHERE id = :id');
        $statement->execute(['id' => $values['course_id']]);
        $courseExists = $statement->fetchColumn() !== false;
    }
    if (!$subjectExists) {
        $errors[] = 'The selected subject is not valid.';
    }
    if (!$courseExists) {
        $errors[] = 'The selected course is not valid.';
    }

    $uploadedFile = $_FILES['pdf'] ?? null;
    $uploadError = is_array($uploadedFile) ? (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

    if ($uploadError !== UPLOAD_ERR_OK) {
        $uploadMessages = [
            UPLOAD_ERR_INI_SIZE => 'The PDF exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The PDF exceeds the allowed upload size.',
            UPLOAD_ERR_PARTIAL => 'The PDF upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Select a PDF file to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded PDF.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the PDF upload.',
        ];
        $errors[] = $uploadMessages[$uploadError] ?? 'The PDF upload failed.';
    } else {
        $tempPath = (string) $uploadedFile['tmp_name'];
        $fileSize = (int) $uploadedFile['size'];
        $originalName = (string) $uploadedFile['name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($fileSize <= 0 || $fileSize > MAX_PDF_SIZE) {
            $errors[] = 'The PDF must be larger than 0 bytes and no more than 10 MB.';
        }
        if ($extension !== 'pdf') {
            $errors[] = 'Only PDF files are allowed.';
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($tempPath);
        if ($mimeType !== 'application/pdf') {
            $errors[] = 'The selected file is not a valid PDF.';
        }

        $header = file_get_contents($tempPath, false, null, 0, 5);
        if ($header !== '%PDF-') {
            $errors[] = 'The selected file does not contain a valid PDF header.';
        }
    }

    if ($errors === []) {
        $uploadDirectory = dirname(__DIR__) . '/uploads/private';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            $errors[] = 'The secure upload folder could not be created.';
        } else {
            $storedName = bin2hex(random_bytes(20)) . '.pdf';
            $destination = $uploadDirectory . '/' . $storedName;

            try {
                $pdo->beginTransaction();
                $statement = $pdo->prepare(
                    "INSERT INTO notes (
                        user_id, subject_id, course_id, title, semester, description,
                        original_file_name, stored_file_name, file_type, file_size,
                        status
                    ) VALUES (
                        :user_id, :subject_id, :course_id, :title, :semester, :description,
                        :original_file_name, :stored_file_name, 'pdf', :file_size,
                        'pending'
                    )"
                );
                $statement->execute([
                    'user_id' => $user['id'],
                    'subject_id' => $values['subject_id'],
                    'course_id' => $values['course_id'],
                    'title' => $values['title'],
                    'semester' => $values['semester'],
                    'description' => $values['description'],
                    'original_file_name' => $originalName,
                    'stored_file_name' => $storedName,
                    'file_size' => $fileSize,
                ]);

                if (!move_uploaded_file($tempPath, $destination)) {
                    throw new RuntimeException('The PDF could not be stored securely.');
                }

                $pdo->commit();
                $_SESSION['flash_success'] = 'PDF uploaded successfully. It is waiting for admin approval.';
                redirect('student/dashboard.php');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (is_file($destination)) {
                    unlink($destination);
                }
                error_log('PDF upload failed: ' . $exception->getMessage());
                $errors[] = 'The PDF could not be uploaded. Please try again.';
            }
        }
    }
}

$pageTitle = 'Upload Notes';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-page">
    <div class="container upload-layout">
        <div class="form-card upload-card">
            <h1>Upload PDF notes</h1>
            <p>PDF files are limited to 10 MB and are reviewed by an administrator before approval.</p>

            <?php if ($errors !== []): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(BASE_URL . 'student/upload.php') ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="title">Note title</label>
                        <input id="title" name="title" type="text" maxlength="150" required
                               value="<?= e($values['title']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="semester">Semester</label>
                        <input id="semester" name="semester" type="text" maxlength="20" required
                               value="<?= e($values['semester']) ?>" placeholder="Example: Semester 3">
                    </div>
                    <div class="form-group">
                        <label for="subject_id">Subject</label>
                        <select id="subject_id" name="subject_id" required>
                            <option value="">Select subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?= (int) $subject['id'] ?>"
                                    <?= (int) $values['subject_id'] === (int) $subject['id'] ? 'selected' : '' ?>>
                                    <?= e($subject['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="course_id">Course</label>
                        <select id="course_id" name="course_id" required>
                            <option value="">Select course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= (int) $course['id'] ?>"
                                    <?= (int) $values['course_id'] === (int) $course['id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" maxlength="5000" required><?= e($values['description']) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="pdf">PDF file (maximum 10 MB)</label>
                    <input id="pdf" name="pdf" type="file" accept=".pdf,application/pdf" required>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Upload PDF</button>
                    <a class="btn btn-outline" href="<?= e(BASE_URL . 'student/dashboard.php') ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
