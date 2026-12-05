<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Цю дію можна виконати лише через форму (POST)');
}

if (!isValidCsrfToken(requestCsrfToken())) {
    http_response_code(403);
    exit('Недійсний CSRF-токен');
}

deletePlant($pdo, (int) ($_POST['id'] ?? 0));

header('Location: index.php');
exit;
