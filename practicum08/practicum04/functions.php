<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDate(string $date): string
{
    return date('d.m.Y', strtotime($date));
}

function nextWateringDate(string $lastWatered, int $intervalDays): string
{
    return date('Y-m-d', strtotime("{$lastWatered} +{$intervalDays} days"));
}

function getAllPlants(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM plants')->fetchAll();
}

function findPlantById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM plants WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $plant = $stmt->fetch();
    return $plant ?: null;
}

function needsWaterToday(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM plants WHERE DATE_ADD(last_watered_at, INTERVAL watering_interval_days DAY) <= CURDATE()')->fetchAll();
}

function findByName(PDO $pdo, string $name): array
{
    $stmt = $pdo->prepare('SELECT * FROM plants WHERE name = :name');
    $stmt->execute([':name' => $name]);
    return $stmt->fetchAll();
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

function updatePlant(PDO $pdo, int $id, string $name, int $wateringIntervalDays, string $lastWateredAt): int
{
    $stmt = $pdo->prepare('UPDATE plants SET name = :name, watering_interval_days = :interval, last_watered_at = :last_watered_at WHERE id = :id');
    $stmt->execute([
        ':name' => $name,
        ':interval' => $wateringIntervalDays,
        ':last_watered_at' => $lastWateredAt,
        ':id' => $id,
    ]);
    return $stmt->rowCount();
}

function markWatered(PDO $pdo, int $id): int
{
    $stmt = $pdo->prepare('UPDATE plants SET last_watered_at = CURDATE() WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount();
}

function deletePlant(PDO $pdo, int $id): int
{
    $stmt = $pdo->prepare('DELETE FROM plants WHERE id = :id');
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
