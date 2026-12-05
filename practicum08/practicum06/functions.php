<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Сталася помилка на сервері'], JSON_UNESCAPED_UNICODE);
});

function sendJson(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function sendSuccess($data, int $status = 200): void
{
    sendJson(['success' => true, 'data' => $data], $status);
}

function sendError(string $message, int $status, array $errors = []): void
{
    $body = ['success' => false, 'error' => $message];
    if (!empty($errors)) {
        $body['errors'] = $errors;
    }
    sendJson($body, $status);
}

function methodNotAllowed(): void
{
    header('Allow: GET, POST');
    sendError('Метод не підтримується для цього ресурсу', 405);
}

function readInput(): array
{
    if (!empty($_POST)) {
        return $_POST;
    }

    $raw = file_get_contents('php://input');
    if (trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        sendError('Тіло запиту не є коректним JSON', 400);
    }

    return $data;
}

function parseId($value): int
{
    if ($value === null || $value === '') {
        sendError('Параметр id обов\'язковий', 400, ['id' => 'Вкажіть id рослини']);
    }

    if (!preg_match('/^\d+$/', (string) $value) || (int) $value <= 0) {
        sendError('Некоректний id', 400, ['id' => 'id має бути цілим числом більше 0']);
    }

    return (int) $value;
}

function normalizePlant(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'watering_interval_days' => (int) $row['watering_interval_days'],
        'last_watered_at' => $row['last_watered_at'],
    ];
}

function findPlant(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM plants WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ? normalizePlant($row) : null;
}

function validatePlant(array $input): array
{
    $errors = [];

    foreach (['name', 'watering_interval_days', 'last_watered_at'] as $field) {
        if (!isset($input[$field]) || trim((string) $input[$field]) === '') {
            $errors[$field] = 'Поле обов\'язкове';
        }
    }

    $name = trim((string) ($input['name'] ?? ''));
    $interval = trim((string) ($input['watering_interval_days'] ?? ''));
    $date = trim((string) ($input['last_watered_at'] ?? ''));

    if (!isset($errors['name']) && mb_strlen($name) > 100) {
        $errors['name'] = 'Не довше за 100 символів';
    }

    if (!isset($errors['watering_interval_days']) && (!preg_match('/^\d+$/', $interval) || (int) $interval <= 0 || (int) $interval > 365)) {
        $errors['watering_interval_days'] = 'Має бути цілим числом від 1 до 365';
    }

    if (!isset($errors['last_watered_at'])) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $errors['last_watered_at'] = 'Має бути датою у форматі РРРР-ММ-ДД';
        } elseif ($date > date('Y-m-d')) {
            $errors['last_watered_at'] = 'Не може бути пізнішою за сьогодні';
        }
    }

    return [
        ['name' => $name, 'watering_interval_days' => (int) $interval, 'last_watered_at' => $date],
        $errors,
    ];
}

function listPlants(PDO $pdo): void
{
    $rows = $pdo->query('SELECT * FROM plants ORDER BY id')->fetchAll();
    sendSuccess(array_map('normalizePlant', $rows));
}

function showPlant(PDO $pdo, $id): void
{
    $plant = findPlant($pdo, parseId($id));

    if ($plant === null) {
        sendError('Рослину не знайдено', 404);
    }

    sendSuccess($plant);
}

function createPlant(PDO $pdo): void
{
    [$values, $errors] = validatePlant(readInput());

    if (!empty($errors)) {
        sendError('Некоректні дані', 400, $errors);
    }

    $stmt = $pdo->prepare('INSERT INTO plants (name, watering_interval_days, last_watered_at) VALUES (:name, :interval, :last_watered_at)');
    $stmt->execute([
        ':name' => $values['name'],
        ':interval' => $values['watering_interval_days'],
        ':last_watered_at' => $values['last_watered_at'],
    ]);

    sendSuccess(findPlant($pdo, (int) $pdo->lastInsertId()), 201);
}

function waterPlant(PDO $pdo, $id): void
{
    $id = parseId($id ?? (readInput()['id'] ?? null));

    if (findPlant($pdo, $id) === null) {
        sendError('Рослину не знайдено', 404);
    }

    $stmt = $pdo->prepare('UPDATE plants SET last_watered_at = CURDATE() WHERE id = :id');
    $stmt->execute([':id' => $id]);

    sendSuccess(findPlant($pdo, $id));
}
