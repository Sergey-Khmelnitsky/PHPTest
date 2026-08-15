<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class DatabaseTestCase extends TestCase
{
    private static ?PDO $pdo = null;
    private static bool $seeded = false;

    protected function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = getenv('MYSQL_HOST') ?: '127.0.0.1';
        $port = getenv('MYSQL_PORT') ?: '3307';
        $db = getenv('MYSQL_DATABASE') ?: 'blog';
        $user = getenv('MYSQL_USER') ?: 'blog';
        $password = getenv('MYSQL_PASSWORD') ?: 'blog';

        try {
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db),
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (\PDOException $e) {
            throw new RuntimeException(
                'Cannot connect to MySQL for tests. Is Docker running? ' . $e->getMessage(),
                0,
                $e
            );
        }

        return self::$pdo;
    }

    protected function seedDatabase(): void
    {
        if (self::$seeded) {
            return;
        }

        $pdo = $this->pdo();

        /** @var array{categories: list<array<string, string>>, articles: list<array<string, mixed>>} $data */
        $data = require dirname(__DIR__, 2) . '/database/seed_data.php';

        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $pdo->exec('TRUNCATE TABLE article_categories');
        $pdo->exec('TRUNCATE TABLE articles');
        $pdo->exec('TRUNCATE TABLE categories');
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

        $pdo->beginTransaction();

        $insertCategory = $pdo->prepare(
            'INSERT INTO categories (name, slug, description) VALUES (:name, :slug, :description)'
        );
        $categoryIds = [];
        foreach ($data['categories'] as $category) {
            $insertCategory->execute([
                'name' => $category['name'],
                'slug' => $category['slug'],
                'description' => $category['description'],
            ]);
            $categoryIds[$category['slug']] = (int) $pdo->lastInsertId();
        }

        $insertArticle = $pdo->prepare(
            'INSERT INTO articles (title, slug, description, body, image, views, published_at)
             VALUES (:title, :slug, :description, :body, :image, :views, :published_at)'
        );
        $insertLink = $pdo->prepare(
            'INSERT INTO article_categories (article_id, category_id) VALUES (:article_id, :category_id)'
        );

        foreach ($data['articles'] as $article) {
            /** @var list<string> $slugs */
            $slugs = $article['category_slugs'];
            $insertArticle->execute([
                'title' => $article['title'],
                'slug' => $article['slug'],
                'description' => $article['description'],
                'body' => $article['body'],
                'image' => $article['image'],
                'views' => $article['views'],
                'published_at' => $article['published_at'],
            ]);
            $articleId = (int) $pdo->lastInsertId();
            foreach ($slugs as $slug) {
                $insertLink->execute([
                    'article_id' => $articleId,
                    'category_id' => $categoryIds[$slug],
                ]);
            }
        }

        $pdo->commit();
        self::$seeded = true;
    }

    protected function reseedDatabase(): void
    {
        self::$seeded = false;
        $this->seedDatabase();
    }
}
