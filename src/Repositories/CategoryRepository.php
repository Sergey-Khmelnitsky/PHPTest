<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Categories that have at least one published article.
     *
     * @return list<array{id: int, name: string, slug: string, description: string, articles_count: int}>
     */
    public function listWithPublishedArticles(): array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.name, c.slug, c.description,
                   COUNT(a.id) AS articles_count
            FROM categories c
            INNER JOIN article_categories ac ON ac.category_id = c.id
            INNER JOIN articles a ON a.id = ac.article_id AND a.published_at <= NOW()
            GROUP BY c.id, c.name, c.slug, c.description
            ORDER BY c.name ASC
        SQL;

        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map([$this, 'mapCategory'], $rows);
    }

    /**
     * @return array{id: int, name: string, slug: string, description: string, articles_count: int}|null
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.name, c.slug, c.description,
                   (
                       SELECT COUNT(*)
                       FROM article_categories ac
                       INNER JOIN articles a ON a.id = ac.article_id AND a.published_at <= NOW()
                       WHERE ac.category_id = c.id
                   ) AS articles_count
            FROM categories c
            WHERE c.slug = :slug
            LIMIT 1
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapCategory($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, name: string, slug: string, description: string, articles_count: int}
     */
    private function mapCategory(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'slug' => (string) $row['slug'],
            'description' => (string) $row['description'],
            'articles_count' => (int) $row['articles_count'],
        ];
    }
}
