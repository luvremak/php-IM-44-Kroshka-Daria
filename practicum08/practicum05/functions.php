<?php

date_default_timezone_set('Europe/Kyiv');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Сталася помилка на сервері'], JSON_UNESCAPED_UNICODE);
});

const PLANT_SELECT = 'SELECT *,
    DATE_ADD(last_watered_at, INTERVAL watering_interval_days DAY) AS next_watering_at,
    DATE_ADD(last_watered_at, INTERVAL watering_interval_days DAY) <= CURDATE() AS needs_water
    FROM plants';

function jsonResponse($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function normalizePlant(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'watering_interval_days' => (int) $row['watering_interval_days'],
        'last_watered_at' => $row['last_watered_at'],
        'next_watering_at' => $row['next_watering_at'],
        'needs_water' => (bool) $row['needs_water'],
    ];
}

function getPlants(PDO $pdo, string $query = ''): array
{
    if ($query === '') {
        $rows = $pdo->query(PLANT_SELECT . ' ORDER BY id')->fetchAll();
    } else {
        $stmt = $pdo->prepare(PLANT_SELECT . ' WHERE name LIKE :q ORDER BY id');
        $stmt->execute([':q' => '%' . $query . '%']);
        $rows = $stmt->fetchAll();
    }
    return array_map('normalizePlant', $rows);
}

function getPlant(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(PLANT_SELECT . ' WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ? normalizePlant($row) : null;
}

function addPlant(PDO $pdo, string $name, int $wateringIntervalDays, string $lastWateredAt): int
{
    $stmt = $pdo->prepare('INSERT INTO plants (name, watering_interval_days, last_watered_at) VALUES (:name, :interval, :last_watered_at)');
    $stmt->execute([
        ':name' => $name,
        ':interval' => $wateringIntervalDays,
        ':last_watered_at' => $lastWateredAt,
    ]);
    return (int) $pdo->lastInsertId();
}

function markWatered(PDO $pdo, int $id): int
{
    $stmt = $pdo->prepare('UPDATE plants SET last_watered_at = CURDATE() WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount();
}

function validatePlant(array $input): array
{
    $values = [
        'name' => trim($input['name'] ?? ''),
        'watering_interval_days' => trim($input['watering_interval_days'] ?? ''),
        'last_watered_at' => trim($input['last_watered_at'] ?? ''),
    ];
    $errors = [];

    if ($values['name'] === '') {
        $errors['name'] = 'Назва обов\'язкова';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Назва не може бути довшою за 100 символів';
    }

    if (!preg_match('/^\d+$/', $values['watering_interval_days']) || (int) $values['watering_interval_days'] <= 0 || (int) $values['watering_interval_days'] > 365) {
        $errors['watering_interval_days'] = 'Інтервал поливу має бути цілим числом від 1 до 365';
    }

    $date = $values['last_watered_at'];
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        $errors['last_watered_at'] = 'Вкажіть коректну дату';
    } elseif ($date > date('Y-m-d')) {
        $errors['last_watered_at'] = 'Дата поливу не може бути пізнішою за сьогодні';
    }

    return [$values, $errors];
}
