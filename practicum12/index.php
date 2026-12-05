<?php
require_once __DIR__ . '/security.php';

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Каталог догляду за рослинами</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <h1>Каталог догляду за рослинами</h1>

        <section class="section">
            <div class="list__head">
                <h2>Потребують поливу</h2>
            </div>
            <div id="needsWater"></div>
        </section>

        <section class="section">
            <div class="list__head">
                <h2>Графік поливу</h2>
                <button type="button" id="chartToggle" class="btn">Пауза</button>
            </div>
            <div class="card chart-card">
                <canvas id="wateringChart" width="880" height="320"></canvas>
            </div>
        </section>

        <section class="section">
            <div class="list__head">
                <h2>Мої рослини</h2>
                <input type="text" id="search" class="search" placeholder="Пошук за назвою" autocomplete="off">
            </div>
            <div id="results"></div>
        </section>

        <form class="card section" id="addForm">
            <h2>Додати рослину</h2>

            <div class="field">
                <label for="name">Назва</label>
                <input type="text" id="name" name="name" maxlength="100" required>
            </div>

            <div class="field">
                <label for="watering_interval_days">Інтервал поливу, днів</label>
                <input type="number" id="watering_interval_days" name="watering_interval_days" min="1" max="365" step="1" required>
            </div>

            <div class="field">
                <label for="last_watered_at">Останній полив</label>
                <input type="date" id="last_watered_at" name="last_watered_at" required>
            </div>

            <p id="formMessage" class="message" hidden></p>

            <button type="submit" class="btn btn--primary">Додати</button>
        </form>
    </main>

    <script src="chart.js"></script>
    <script src="script.js"></script>
</body>
</html>
