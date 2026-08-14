<?php

declare(strict_types=1);

$host = getenv('MYSQL_HOST') ?: 'mysql';
$db = getenv('MYSQL_DATABASE') ?: 'blog';
$user = getenv('MYSQL_USER') ?: 'blog';
$password = getenv('MYSQL_PASSWORD') ?: 'blog';

$phpVersion = PHP_VERSION;
$dbOk = false;
$dbMessage = '';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $db),
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $dbOk = true;
    $dbMessage = 'Connected, MySQL ' . $version;
} catch (PDOException $e) {
    $dbMessage = $e->getMessage();
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>PHP Blog — Docker</title>
    <style>
        body { font-family: sans-serif; max-width: 40rem; margin: 3rem auto; line-height: 1.5; }
        .ok { color: #0a7a32; }
        .fail { color: #b00020; }
    </style>
</head>
<body>
    <h1>Docker environment</h1>
    <p>PHP <strong><?= htmlspecialchars($phpVersion, ENT_QUOTES, 'UTF-8') ?></strong></p>
    <p class="<?= $dbOk ? 'ok' : 'fail' ?>">
        MySQL: <?= htmlspecialchars($dbMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>
</body>
</html>
