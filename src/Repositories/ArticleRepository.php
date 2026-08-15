<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Http\ListQuery;
use PDO;

final class ArticleRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array{
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int
     * }
     */
    public function listPublished(?string $categorySlug, ListQuery $query): array
    {
        $orderSql = $this->orderClause($query);

        if ($categorySlug !== null) {
            $countSql = <<<'SQL'
                SELECT COUNT(*)
                FROM articles a
                INNER JOIN article_categories ac ON ac.article_id = a.id
                INNER JOIN categories c ON c.id = ac.category_id AND c.slug = :category_slug
                WHERE a.published_at <= NOW()
            SQL;
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute(['category_slug' => $categorySlug]);
            $total = (int) $countStmt->fetchColumn();

            $listSql = <<<SQL
                SELECT a.id, a.title, a.slug, a.description, a.image, a.views, a.published_at
                FROM articles a
                INNER JOIN article_categories ac ON ac.article_id = a.id
                INNER JOIN categories c ON c.id = ac.category_id AND c.slug = :category_slug
                WHERE a.published_at <= NOW()
                ORDER BY {$orderSql}
                LIMIT :limit OFFSET :offset
            SQL;
            $listStmt = $this->pdo->prepare($listSql);
            $listStmt->bindValue('category_slug', $categorySlug);
        } else {
            $total = (int) $this->pdo->query(
                'SELECT COUNT(*) FROM articles WHERE published_at <= NOW()'
            )->fetchColumn();

            $listSql = <<<SQL
                SELECT a.id, a.title, a.slug, a.description, a.image, a.views, a.published_at
                FROM articles a
                WHERE a.published_at <= NOW()
                ORDER BY {$orderSql}
                LIMIT :limit OFFSET :offset
            SQL;
            $listStmt = $this->pdo->prepare($listSql);
        }

        $listStmt->bindValue('limit', $query->perPage, PDO::PARAM_INT);
        $listStmt->bindValue('offset', $query->offset(), PDO::PARAM_INT);
        $listStmt->execute();

        $items = array_map([$this, 'mapSummary'], $listStmt->fetchAll());

        return [
            'items' => $items,
            'total' => $total,
            'page' => $query->page,
            'per_page' => $query->perPage,
        ];
    }

    /**
     * Full published article by slug, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        $sql = <<<'SQL'
            SELECT a.id, a.title, a.slug, a.description, a.body, a.image, a.views, a.published_at
            FROM articles a
            WHERE a.slug = :slug AND a.published_at <= NOW()
            LIMIT 1
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $article = $this->mapFull($row);
        $article['categories'] = $this->categoriesForArticle((int) $article['id']);

        return $article;
    }

    public function incrementViews(int $articleId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE articles SET views = views + 1 WHERE id = :id'
        );
        $stmt->execute(['id' => $articleId]);
    }

    /**
     * Latest published articles per category (one query, window function).
     *
     * @param list<int> $categoryIds
     * @return array<int, list<array<string, mixed>>> map category_id => summaries
     */
    public function latestPublishedByCategoryIds(array $categoryIds, int $limit = 3): array
    {
        if ($categoryIds === [] || $limit < 1) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach (array_values($categoryIds) as $i => $id) {
            $key = 'cid' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = (int) $id;
        }

        $inList = implode(', ', $placeholders);

        $sql = <<<SQL
            SELECT id, title, slug, description, image, views, published_at, category_id
            FROM (
                SELECT a.id, a.title, a.slug, a.description, a.image, a.views, a.published_at,
                       ac.category_id,
                       ROW_NUMBER() OVER (
                           PARTITION BY ac.category_id
                           ORDER BY a.published_at DESC, a.id DESC
                       ) AS rn
                FROM articles a
                INNER JOIN article_categories ac ON ac.article_id = a.id
                WHERE a.published_at <= NOW()
                  AND ac.category_id IN ({$inList})
            ) ranked
            WHERE rn <= :limit
            ORDER BY category_id ASC, published_at DESC, id DESC
        SQL;

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $grouped = [];
        foreach ($categoryIds as $id) {
            $grouped[(int) $id] = [];
        }

        foreach ($stmt->fetchAll() as $row) {
            $categoryId = (int) $row['category_id'];
            $grouped[$categoryId][] = $this->mapSummary($row);
        }

        return $grouped;
    }

    /**
     * Up to 3 related published articles from shared categories.
     *
     * @return list<array<string, mixed>>
     */
    public function related(string $slug, int $limit = 3): array
    {
        $article = $this->findPublishedBySlug($slug);
        if ($article === null) {
            return [];
        }

        $sql = <<<'SQL'
            SELECT DISTINCT a.id, a.title, a.slug, a.description, a.image, a.views, a.published_at
            FROM articles a
            INNER JOIN article_categories ac ON ac.article_id = a.id
            WHERE a.published_at <= NOW()
              AND a.id != :article_id
              AND ac.category_id IN (
                  SELECT category_id FROM article_categories WHERE article_id = :article_id2
              )
            ORDER BY a.published_at DESC, a.id DESC
            LIMIT :limit
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('article_id', (int) $article['id'], PDO::PARAM_INT);
        $stmt->bindValue('article_id2', (int) $article['id'], PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'mapSummary'], $stmt->fetchAll());
    }

    private function orderClause(ListQuery $query): string
    {
        $column = $query->sort === ListQuery::SORT_VIEWS ? 'a.views' : 'a.published_at';
        $direction = $query->order === ListQuery::ORDER_ASC ? 'ASC' : 'DESC';

        return "{$column} {$direction}, a.id DESC";
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapSummary(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'description' => (string) $row['description'],
            'image' => (string) $row['image'],
            'views' => (int) $row['views'],
            'published_at' => (string) $row['published_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapFull(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'description' => (string) $row['description'],
            'body' => (string) $row['body'],
            'image' => (string) $row['image'],
            'views' => (int) $row['views'],
            'published_at' => (string) $row['published_at'],
        ];
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function categoriesForArticle(int $articleId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.name, c.slug
             FROM categories c
             INNER JOIN article_categories ac ON ac.category_id = c.id
             WHERE ac.article_id = :article_id
             ORDER BY c.slug ASC'
        );
        $stmt->execute(['article_id' => $articleId]);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'slug' => (string) $row['slug'],
            ];
        }, $stmt->fetchAll());
    }
}
