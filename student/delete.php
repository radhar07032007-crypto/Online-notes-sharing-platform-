<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = require __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/dashboard.php');
}

if (!csrf_valid($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash_error'] = 'Unable to delete the note. Invalid security token.';
    redirect('student/dashboard.php');
}

$noteId = filter_input(INPUT_POST, 'note_id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($noteId === false || $noteId === null) {
    $_SESSION['flash_error'] = 'The selected note could not be found.';
    redirect('student/dashboard.php');
}

$statement = $pdo->prepare(
    'SELECT id, stored_file_name
     FROM notes
     WHERE id = :id AND user_id = :user_id
     LIMIT 1'
);
$statement->execute([
    'id' => $noteId,
    'user_id' => $user['id'],
]);
$note = $statement->fetch();

if ($note === false) {
    $_SESSION['flash_error'] = 'Note not found or access denied.';
    redirect('student/dashboard.php');
}

$uploadDirectory = dirname(__DIR__) . '/uploads/private';
$storedName = (string) $note['stored_file_name'];

if (!preg_match('/^[a-f0-9]{40}\.pdf$/', $storedName)) {
    error_log('Unsafe stored filename encountered for note ID ' . $noteId);
    $_SESSION['flash_error'] = 'The note file is invalid and could not be deleted.';
    redirect('student/dashboard.php');
}

$filePath = $uploadDirectory . '/' . $storedName;
$temporaryPath = '';
$fileWasMoved = false;
$databaseDeleted = false;

try {
    if (is_file($filePath)) {
        $temporaryPath = $uploadDirectory . '/.delete-' . bin2hex(random_bytes(16)) . '.pdf';
        if (!rename($filePath, $temporaryPath)) {
            throw new RuntimeException('The PDF file could not be prepared for deletion.');
        }
        $fileWasMoved = true;
    }

    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        'DELETE FROM notes WHERE id = :id AND user_id = :user_id'
    );
    $statement->execute([
        'id' => $noteId,
        'user_id' => $user['id'],
    ]);

    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('The note record was not deleted.');
    }

    $pdo->commit();
    $databaseDeleted = true;

    if ($fileWasMoved && !unlink($temporaryPath)) {
        throw new RuntimeException('The database record was deleted, but the PDF cleanup failed.');
    }

    $_SESSION['flash_success'] = 'Note deleted successfully.';
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($databaseDeleted) {
        if ($fileWasMoved && is_file($temporaryPath) && !unlink($temporaryPath)) {
            error_log('Could not remove temporary PDF after note deletion: ' . $exception->getMessage());
        }
        $_SESSION['flash_error'] = 'The note record was deleted, but the PDF cleanup failed.';
    } else {
        if ($fileWasMoved && is_file($temporaryPath) && !is_file($filePath)) {
            if (!rename($temporaryPath, $filePath)) {
                error_log('Could not restore PDF after failed note deletion: ' . $exception->getMessage());
            }
        }
        error_log('Note deletion failed: ' . $exception->getMessage());
        $_SESSION['flash_error'] = 'Unable to delete the note. Please try again.';
    }
}

redirect('student/dashboard.php');
