<?php
declare(strict_types=1);

$pdo = require __DIR__ . '/config/database.php';

$database = $pdo->query('SELECT DATABASE() AS database_name')->fetch();
$tableCount = $pdo->query(
    "SELECT COUNT(*) AS table_count
     FROM information_schema.tables
     WHERE table_schema = DATABASE()"
)->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Test</title>
</head>
<body>
    <h1>Database connection test</h1>
    <p>Connected database: <?= htmlspecialchars($database['database_name'], ENT_QUOTES, 'UTF-8') ?></p>
    <p>Tables found: <?= (int) $tableCount['table_count'] ?></p>
    <p><strong>Connection successful.</strong></p>
</body>
</html>
