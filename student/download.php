<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = require __DIR__ . '/../config/database.php';

$noteId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($noteId === false || $noteId === null) {
    http_response_code(404);
    exit('Note not found.');
}

$statement = $pdo->prepare(
    "SELECT id, user_id, original_file_name, stored_file_name, file_type
     FROM notes
     WHERE id = :id AND user_id = :user_id
     LIMIT 1"
);
$statement->execute([
    'id' => $noteId,
    'user_id' => $user['id'],
]);
$note = $statement->fetch();

if ($note === false) {
    http_response_code(404);
    exit('Note not found or access denied.');
}

$filePath = dirname(__DIR__) . '/uploads/private/' . $note['stored_file_name'];
if (!is_file($filePath) || $note['file_type'] !== 'pdf') {
    http_response_code(404);
    exit('The uploaded PDF file is unavailable.');
}

try {
    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'UPDATE notes SET download_count = download_count + 1 WHERE id = :id'
    );
    $statement->execute(['id' => $note['id']]);

    $statement = $pdo->prepare(
        'INSERT INTO downloads (note_id, user_id) VALUES (:note_id, :user_id)'
    );
    $statement->execute([
        'note_id' => $note['id'],
        'user_id' => $user['id'],
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Download tracking failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to record the download.');
}

$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $note['original_file_name']) ?: 'note.pdf';
$fileSize = filesize($filePath);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . $fileSize);
header('Cache-Control: private, no-store');

readfile($filePath);
exit;
