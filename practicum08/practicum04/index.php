<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

csrfToken();

$plants = getAllPlants($pdo);
$needWater = needsWaterToday($pdo);
$needWaterIds = array_column($needWater, 'id');

$searchName = trim($_GET['name'] ?? '');
$searchResults = $searchName !== '' ? findByName($pdo, $searchName) : [];

$values = ['name' => '', 'watering_interval_days' => '', 'last_watered_at' => ''];
$errors = [];
$formAction = 'add.php';
$formTitle = 'Додати рослину';
$formButton = 'Додати';
$formId = null;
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
                <h2>Мої рослини</h2>
            </div>

            <table>
                <tr>
                    <th>Назва</th>
                    <th>Інтервал</th>
                    <th>Останній полив</th>
                    <th>Наступний полив</th>
                    <th></th>
                </tr>
                <?php foreach ($plants as $plant): ?>
                    <tr>
                        <td>
                            <?= e($plant['name']) ?>
                            <?php if (in_array($plant['id'], $needWaterIds)): ?>
                                <span class="label label--water">Потребує поливу</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $plant['watering_interval_days'] ?> дн.</td>
                        <td><?= formatDate($plant['last_watered_at']) ?></td>
                        <td><?= formatDate(nextWateringDate($plant['last_watered_at'], (int) $plant['watering_interval_days'])) ?></td>
                        <td class="actions">
                            <form method="post" action="water.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $plant['id'] ?>">
                                <button type="submit" class="btn btn--leaf">Полито</button>
                            </form>
                            <a class="btn" href="edit.php?id=<?= (int) $plant['id'] ?>">Редагувати</a>
                            <form method="post" action="delete.php" class="js-delete" data-name="<?= e($plant['name']) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $plant['id'] ?>">
                                <button type="submit" class="btn btn--danger">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>

        <p class="summary">Потребують поливу сьогодні: <strong><?= count($needWater) ?></strong></p>

        <div class="grid">
            <?php require __DIR__ . '/plant_form.php'; ?>

            <form class="card" method="get" action="index.php">
                <h2>Пошук за назвою</h2>
                <div class="field">
                    <label for="search">Назва</label>
                    <input type="text" id="search" name="name" value="<?= e($searchName) ?>">
                </div>
                <button type="submit" class="btn btn--primary">Знайти</button>

                <?php if ($searchName !== ''): ?>
                    <?php if (empty($searchResults)): ?>
                        <p class="muted">Нічого не знайдено</p>
                    <?php else: ?>
                        <ul class="names">
                            <?php foreach ($searchResults as $plant): ?>
                                <li><?= e($plant['name']) ?> · полив <?= formatDate($plant['last_watered_at']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>
    </main>

    <script>
        document.querySelectorAll('.js-delete').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!confirm(`Видалити рослину «${form.dataset.name}»?`)) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
