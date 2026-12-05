<?php
require_once __DIR__ . '/functions.php';

try {
    $pdo = require_once __DIR__ . '/db.php';
    $rows = getPlants($pdo, trim($_GET['q'] ?? ''));
    jsonResponse($rows);
} catch (PDOException $e) {
    error_log((string) $e);
    jsonResponse(['error' => 'Помилка бази даних'], 500);
}
