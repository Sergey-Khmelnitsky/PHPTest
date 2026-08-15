<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = getenv('MYSQL_HOST') ?: 'mysql';
        $db = getenv('MYSQL_DATABASE') ?: 'blog';
        $user = getenv('MYSQL_USER');
        $password = getenv('MYSQL_PASSWORD');

        if (!is_string($user) || $user === '' || !is_string($password) || $password === '') {
            throw new RuntimeException('Database configuration is incomplete.');
        }

        try {
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $db),
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', 0, $e);
        }

        return self::$pdo;
    }
}
