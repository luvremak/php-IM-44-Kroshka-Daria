<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;
$optimized = ($_GET['mode'] ?? 'after') !== 'before';

$start = microtime(true);

try {
    if ($resource === 'csrf') {
        if ($method !== 'GET') {
            header('Allow: GET');
            throw new ApiException('Метод не підтримується для цього ресурсу', 405);
        }
        sendJson(['success' => true, 'data' => ['csrf_token' => csrfToken()]]);
    }

    if ($resource !== 'plants') {
        throw new ApiException('Невідомий ресурс', 404);
    }

    if (!in_array($method, ['GET', 'POST'], true) || ($method === 'GET' && $action !== null)) {
        header('Allow: GET, POST');
        throw new ApiException('Метод не підтримується для цього ресурсу', 405);
    }

    if ($method === 'POST' && !isValidCsrfToken(requestCsrfToken(readInput()))) {
        throw new ApiException('Недійсний CSRF-токен', 403);
    }

    $pdo = require_once __DIR__ . '/db.php';

    [$data, $status] = match (true) {
        $method === 'GET' && $id === null => [listPlants($pdo, $optimized), 200],
        $method === 'GET' => [showPlant($pdo, $id), 200],
        $action === null => [createPlant($pdo), 201],
        $action === 'water' => [waterPlant($pdo, $id), 200],
        default => throw new ApiException('Невідома дія: ' . $action, 400),
    };

    $elapsedMs = (microtime(true) - $start) * 1000;
    $peakMemoryMb = memory_get_peak_usage(true) / 1024 / 1024;
    $queries = CountingPDO::$queries;

    error_log(sprintf(
        'plants api [%s %s]: час %.2f мс, пам\'ять %.2f МБ, SQL-запитів %d, кеш %s',
        $method,
        $optimized ? 'after' : 'before',
        $elapsedMs,
        $peakMemoryMb,
        $queries,
        Cache::$lastStatus
    ));

    header('X-Mode: ' . ($optimized ? 'after' : 'before'));
    header('X-Time-Ms: ' . round($elapsedMs, 2));
    header('X-Memory-Mb: ' . round($peakMemoryMb, 2));
    header('X-Query-Count: ' . $queries);
    header('X-Cache: ' . Cache::$lastStatus);

    sendJson(['success' => true, 'data' => $data], $status);
} catch (ApiException $e) {
    $body = ['success' => false, 'error' => $e->getMessage()];
    if (!empty($e->errors)) {
        $body['errors'] = $e->errors;
    }
    sendJson($body, $e->status);
} catch (PDOException $e) {
    error_log((string) $e);
    sendJson(['success' => false, 'error' => 'Помилка бази даних'], 500);
}
