<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

if ($resource !== 'plants') {
    sendError('Невідомий ресурс', 404);
}

if (!in_array($method, ['GET', 'POST'], true)) {
    methodNotAllowed();
}

try {
    $pdo = require_once __DIR__ . '/db.php';

    match (true) {
        $method === 'GET' && $action !== null => methodNotAllowed(),
        $method === 'GET' && $id === null => listPlants($pdo),
        $method === 'GET' => showPlant($pdo, $id),
        $action === null => createPlant($pdo),
        $action === 'water' => waterPlant($pdo, $id),
        default => sendError('Невідома дія: ' . $action, 400),
    };
} catch (PDOException $e) {
    sendError('Помилка бази даних', 500);
}
