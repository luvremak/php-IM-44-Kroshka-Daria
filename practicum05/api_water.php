<?php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Дозволено лише POST'], 405);
}

$id = (int) ($_POST['id'] ?? 0);

try {
    $pdo = require_once __DIR__ . '/db.php';

    if (getPlant($pdo, $id) === null) {
        jsonResponse(['error' => 'Рослину не знайдено'], 404);
    }

    markWatered($pdo, $id);
    jsonResponse(getPlant($pdo, $id));
} catch (PDOException $e) {
    jsonResponse(['error' => 'Помилка бази даних'], 500);
}
