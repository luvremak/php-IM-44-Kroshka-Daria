<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Europe/Kyiv');

require_once __DIR__ . '/classes/Plant.php';
require_once __DIR__ . '/classes/Succulent.php';
require_once __DIR__ . '/classes/Garden.php';
require_once __DIR__ . '/lib/functions.php';

$today = date('Y-m-d');

$garden = new Garden();
$garden->addPlant(new Plant('Фікус', 7, '2026-11-27', 'легкий'));
$garden->addPlant(new Plant('Орхідея', 5, '2026-12-01', 'вибагливий'));
$garden->addPlant(new Plant('Монстера', 6, '2026-12-03', 'легкий'));
$garden->addPlant(new Succulent('Алое', 14, '2026-11-25', 'легкий', 'яскраве розсіяне'));
$garden->addPlant(new Succulent('Ехеверія', 10, '2026-11-24', 'середній', 'пряме сонце'));
$garden->addPlant(new Succulent('Хавортія', 21, '2026-11-20', 'легкий', 'півтінь'));

$needWater = $garden->needsWaterToday($today);
$easyCare = $garden->findByCare('легкий');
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

        <section class="list">
            <div class="list__head">
                <h2>Мій сад</h2>
            </div>

            <ul class="plants">
                <?php foreach ($garden->getPlants() as $plant): ?>
                    <?php $next = nextWateringDate($plant->getLastWatered(), $plant->getWateringIntervalDays()); ?>
                    <li class="plant plant--stack">
                        <div class="plant__top">
                            <span class="badge <?= $plant instanceof Succulent ? 'badge--succulent' : '' ?>">
                                <?= $plant instanceof Succulent ? 'Сукулент' : 'Рослина' ?>
                            </span>
                            <?php if ($next <= $today): ?>
                                <span class="label label--water">Потребує поливу</span>
                            <?php endif; ?>
                        </div>
                        <span class="plant__name"><?= $plant->getInfo() ?></span>
                        <span class="plant__meta"><?= formatInterval($plant->getWateringIntervalDays()) ?> · наступний полив <?= formatDate($next) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <p class="summary">Потребують поливу сьогодні: <strong><?= count($needWater) ?></strong></p>

        <div class="card group">
            <h2>Легкий догляд</h2>
            <ul class="names">
                <?php foreach ($easyCare as $plant): ?>
                    <li><?= $plant->getName() ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </main>
</body>
</html>
