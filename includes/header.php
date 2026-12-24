<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Online Notes Sharing Platform for students">
    <title><?= e($pageTitle ?? 'Online Notes Sharing') ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL . 'assets/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main>
