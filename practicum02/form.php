<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Europe/Kyiv');

$today = date('Y-m-d');

$plants = [
    ['name' => 'Фікус',        'wateringIntervalDays' => 7,  'lastWatered' => '2026-11-27'],
    ['name' => 'Кактус',       'wateringIntervalDays' => 14, 'lastWatered' => '2026-11-30'],
    ['name' => 'Орхідея',      'wateringIntervalDays' => 5,  'lastWatered' => '2026-12-01'],
    ['name' => 'Монстера',     'wateringIntervalDays' => 6,  'lastWatered' => '2026-12-03'],
    ['name' => 'Сансев\'єрія', 'wateringIntervalDays' => 10, 'lastWatered' => '2026-11-23'],
];

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function isValidDate(string $date): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
        return false;
    }
    return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function formatDate(string $date): string {
    return date('d.m.Y', strtotime($date));
}

$errors = [];
$name = '';
$wateringIntervalDays = '';
$lastWatered = '';
$accepted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $wateringIntervalDays = trim($_POST['wateringIntervalDays'] ?? '');
    $lastWatered = trim($_POST['lastWatered'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Назва обов\'язкова';
    }

    if (!preg_match('/^\d+$/', $wateringIntervalDays) || (int) $wateringIntervalDays <= 0) {
        $errors['wateringIntervalDays'] = 'Інтервал поливу має бути цілим числом більше 0';
    }

    if (!isValidDate($lastWatered)) {
        $errors['lastWatered'] = 'Вкажіть коректну дату';
    } elseif ($lastWatered > $today) {
        $errors['lastWatered'] = 'Дата поливу не може бути пізнішою за сьогодні';
    }

    if (empty($errors)) {
        $accepted = [
            'name' => $name,
            'wateringIntervalDays' => (int) $wateringIntervalDays,
            'lastWatered' => $lastWatered,
        ];
        $plants[] = $accepted;
        $name = '';
        $wateringIntervalDays = '';
        $lastWatered = '';
    }
}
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

        <?php if ($accepted !== null): ?>
            <div class="notice">
                <p class="notice__title">Рослину додано</p>
                <p>Назва: <strong><?= e($accepted['name']) ?></strong></p>
                <p>Інтервал поливу: <strong><?= $accepted['wateringIntervalDays'] ?> дн.</strong></p>
                <p>Останній полив: <strong><?= formatDate($accepted['lastWatered']) ?></strong></p>
            </div>
        <?php endif; ?>

        <form class="card" id="plantForm" method="post" action="form.php">
            <h2>Додати рослину</h2>

            <div class="field">
                <label for="name">Назва</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
                <?php if (isset($errors['name'])): ?>
                    <p class="error"><?= $errors['name'] ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="wateringIntervalDays">Інтервал поливу, днів</label>
                <input type="number" id="wateringIntervalDays" name="wateringIntervalDays" min="1" step="1" value="<?= e($wateringIntervalDays) ?>" required>
                <?php if (isset($errors['wateringIntervalDays'])): ?>
                    <p class="error"><?= $errors['wateringIntervalDays'] ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="lastWatered">Останній полив</label>
                <input type="date" id="lastWatered" name="lastWatered" max="<?= $today ?>" value="<?= e($lastWatered) ?>" required>
                <?php if (isset($errors['lastWatered'])): ?>
                    <p class="error"><?= $errors['lastWatered'] ?></p>
                <?php endif; ?>
            </div>

            <p class="error" id="clientError" hidden></p>

            <button type="submit">Додати</button>
        </form>

        <section class="list">
            <div class="list__head">
                <h2>Мої рослини</h2>
                <select id="sort">
                    <option value="name">За назвою</option>
                    <option value="date">За датою поливу</option>
                </select>
            </div>

            <ul class="plants" id="plantList">
                <?php foreach ($plants as $plant): ?>
                    <li class="plant" data-name="<?= e($plant['name']) ?>" data-date="<?= e($plant['lastWatered']) ?>">
                        <span class="plant__name"><?= e($plant['name']) ?></span>
                        <span class="plant__meta">кожні <?= $plant['wateringIntervalDays'] ?> дн. · полив <?= formatDate($plant['lastWatered']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>

    <script>
        const form = document.getElementById('plantForm');
        const clientError = document.getElementById('clientError');

        function getToday() {
            const now = new Date();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            return `${now.getFullYear()}-${month}-${day}`;
        }

        form.addEventListener('submit', (event) => {
            const days = form.wateringIntervalDays.value.trim();
            const date = form.lastWatered.value;
            let message = '';

            if (!/^\d+$/.test(days) || Number(days) <= 0) {
                message = 'Інтервал поливу має бути цілим числом більше 0';
            } else if (date > getToday()) {
                message = 'Дата поливу не може бути пізнішою за сьогодні';
            }

            if (message !== '') {
                event.preventDefault();
                clientError.textContent = message;
                clientError.hidden = false;
            } else {
                clientError.hidden = true;
            }
        });

        const sortSelect = document.getElementById('sort');
        const plantList = document.getElementById('plantList');

        function sortPlants(by) {
            const items = Array.from(plantList.children);
            items.sort((a, b) => {
                if (by === 'date') {
                    return a.dataset.date.localeCompare(b.dataset.date);
                }
                return a.dataset.name.localeCompare(b.dataset.name, 'uk');
            });
            items.forEach((item) => plantList.appendChild(item));
        }

        const savedSort = localStorage.getItem('plantSort') || 'name';
        sortSelect.value = savedSort;
        sortPlants(savedSort);

        sortSelect.addEventListener('change', () => {
            localStorage.setItem('plantSort', sortSelect.value);
            sortPlants(sortSelect.value);
        });
    </script>
</body>
</html>
