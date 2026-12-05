<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Дозволено лише POST'], 405);
}

if (!isValidCsrfToken(requestCsrfToken())) {
    jsonResponse(['error' => 'Недійсний CSRF-токен'], 403);
}

$input = $_POST;
if (empty($input)) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

[$values, $errors] = validatePlant($input);

if (!empty($errors)) {
    jsonResponse(['error' => 'Перевірте дані форми', 'errors' => $errors], 422);
}

try {
    $pdo = require_once __DIR__ . '/db.php';
    $id = addPlant($pdo, $values['name'], (int) $values['watering_interval_days'], $values['last_watered_at']);
    jsonResponse(getPlant($pdo, $id), 201);
} catch (PDOException $e) {
    error_log((string) $e);
    jsonResponse(['error' => 'Помилка бази даних'], 500);
}
