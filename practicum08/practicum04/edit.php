<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

csrfToken();

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$plant = findPlantById($pdo, $id);

if ($plant === null) {
    http_response_code(404);
    echo 'Рослину не знайдено. <a href="index.php">До списку</a>';
    exit;
}

$values = [
    'name' => $plant['name'],
    'watering_interval_days' => (string) $plant['watering_interval_days'],
    'last_watered_at' => $plant['last_watered_at'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isValidCsrfToken(requestCsrfToken())) {
        http_response_code(403);
        exit('Недійсний CSRF-токен');
    }

    [$values, $errors] = validatePlant($_POST);

    if (empty($errors)) {
        updatePlant($pdo, $id, $values['name'], (int) $values['watering_interval_days'], $values['last_watered_at']);
        header('Location: index.php');
        exit;
    }
}

$formAction = 'edit.php';
$formTitle = 'Редагувати рослину';
$formButton = 'Зберегти';
$formId = $id;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагувати рослину</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container--narrow">
        <a class="back" href="index.php">← До списку</a>
        <?php require __DIR__ . '/plant_form.php'; ?>
    </main>
</body>
</html>
