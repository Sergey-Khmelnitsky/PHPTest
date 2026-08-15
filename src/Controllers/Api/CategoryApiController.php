<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Http\JsonResponse;
use App\Http\ListQuery;
use App\Repositories\ArticleRepository;
use App\Repositories\CategoryRepository;
use InvalidArgumentException;
use PDO;
use Smarty;

final class CategoryApiController
{
    public function index(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty, $params);
        $repo = new CategoryRepository($pdo);
        JsonResponse::send(['data' => $repo->listWithPublishedArticles()]);
    }

    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty);
        $slug = (string) ($params['slug'] ?? '');
        $repo = new CategoryRepository($pdo);
        $category = $repo->findBySlug($slug);

        if ($category === null) {
            JsonResponse::error('not_found', 'Category not found.', 404);
            return;
        }

        JsonResponse::send(['data' => $category]);
    }

    public function articles(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty);
        $slug = (string) ($params['slug'] ?? '');
        $categories = new CategoryRepository($pdo);
        $category = $categories->findBySlug($slug);

        if ($category === null) {
            JsonResponse::error('not_found', 'Category not found.', 404);
            return;
        }

        try {
            $query = ListQuery::fromArray($_GET);
        } catch (InvalidArgumentException $e) {
            JsonResponse::error('bad_request', $e->getMessage(), 400);
            return;
        }

        $articles = new ArticleRepository($pdo);
        $result = $articles->listPublished($slug, $query);

        JsonResponse::send([
            'data' => $result['items'],
            'meta' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'per_page' => $result['per_page'],
                'category' => [
                    'slug' => $category['slug'],
                    'name' => $category['name'],
                ],
            ],
        ]);
    }
}
