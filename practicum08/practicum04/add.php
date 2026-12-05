<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isValidCsrfToken(requestCsrfToken())) {
    http_response_code(403);
    exit('Недійсний CSRF-токен');
}

[$values, $errors] = validatePlant($_POST);

if (empty($errors)) {
    addPlant($pdo, $values['name'], (int) $values['watering_interval_days'], $values['last_watered_at']);
    header('Location: index.php');
    exit;
}

$formAction = 'add.php';
$formTitle = 'Додати рослину';
$formButton = 'Додати';
$formId = null;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати рослину</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container--narrow">
        <a class="back" href="index.php">← До списку</a>
        <?php require __DIR__ . '/plant_form.php'; ?>
    </main>
</body>
</html>
