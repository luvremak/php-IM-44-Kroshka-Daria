<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    markWatered($pdo, (int) ($_POST['id'] ?? 0));
}

header('Location: index.php');
exit;
