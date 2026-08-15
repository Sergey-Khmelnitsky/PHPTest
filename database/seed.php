<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run from CLI: php database/seed.php\n");
    exit(1);
}

$host = getenv('MYSQL_HOST') ?: 'mysql';
$db = getenv('MYSQL_DATABASE') ?: 'blog';
$user = getenv('MYSQL_USER') ?: 'blog';
$password = getenv('MYSQL_PASSWORD') ?: 'blog';

/** @var array{categories: list<array<string, string>>, articles: list<array<string, mixed>>} $data */
$data = require __DIR__ . '/seed_data.php';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $db),
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    fwrite(STDERR, 'DB connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

try {
    // TRUNCATE implicitly commits in MySQL — keep it outside a transaction.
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
        if ($slugs === []) {
            throw new RuntimeException('Article without categories: ' . $article['slug']);
        }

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
            if (!isset($categoryIds[$slug])) {
                throw new RuntimeException('Unknown category slug: ' . $slug);
            }
            $insertLink->execute([
                'article_id' => $articleId,
                'category_id' => $categoryIds[$slug],
            ]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$categoriesCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$articlesCount = (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$linksCount = (int) $pdo->query('SELECT COUNT(*) FROM article_categories')->fetchColumn();

echo "Seed completed." . PHP_EOL;
echo "Categories: {$categoriesCount}" . PHP_EOL;
echo "Articles:   {$articlesCount}" . PHP_EOL;
echo "Links:      {$linksCount}" . PHP_EOL;

$distribution = $pdo->query(
    'SELECT c.slug, COUNT(ac.article_id) AS cnt
     FROM categories c
     LEFT JOIN article_categories ac ON ac.category_id = c.id
     GROUP BY c.id
     ORDER BY cnt ASC, c.slug ASC'
);

echo PHP_EOL . 'Per category:' . PHP_EOL;
foreach ($distribution as $row) {
    echo sprintf('  %-16s %d', $row['slug'], $row['cnt']) . PHP_EOL;
}
