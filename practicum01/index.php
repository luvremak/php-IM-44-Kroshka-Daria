<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

$plants = [
    ['name' => 'Фікус',      'wateringIntervalDays' => 7,  'daysSinceWatered' => 8],
    ['name' => 'Кактус',     'wateringIntervalDays' => 14, 'daysSinceWatered' => 5],
    ['name' => 'Орхідея',    'wateringIntervalDays' => 5,  'daysSinceWatered' => 5],
    ['name' => 'Монстера',   'wateringIntervalDays' => 6,  'daysSinceWatered' => 2],
    ['name' => 'Сансев\'єрія', 'wateringIntervalDays' => 10, 'daysSinceWatered' => 12],
];

function formatPlant(array $plant): string {
    return "{$plant['name']} (полив кожні {$plant['wateringIntervalDays']} дн., минуло {$plant['daysSinceWatered']} дн.)";
}

function getPlantLabel(array $plant): string {
    if ($plant['daysSinceWatered'] >= $plant['wateringIntervalDays']) {
        return 'Потребує поливу';
    } else {
        return '—';
    }
}

$needWaterCount = count(array_filter(
    $plants,
    fn(array $plant): bool => $plant['daysSinceWatered'] >= $plant['wateringIntervalDays']
));
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Каталог догляду за рослинами</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <h1>Каталог догляду за рослинами</h1>

        <table>
            <tr>
                <th>Рослина</th>
                <th>Мітка</th>
            </tr>
            <?php foreach ($plants as $plant): ?>
                <?php $label = getPlantLabel($plant); ?>
                <tr>
                    <td><?= formatPlant($plant) ?></td>
                    <td><span class="label <?= $label === 'Потребує поливу' ? 'label--water' : '' ?>"><?= $label ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <p class="summary">Кількість рослин, що потребують поливу сьогодні: <strong><?= $needWaterCount ?></strong></p>
    </main>
</body>
</html>
