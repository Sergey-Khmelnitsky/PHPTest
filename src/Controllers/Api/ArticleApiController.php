<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Http\JsonResponse;
use App\Http\ListQuery;
use App\Repositories\ArticleRepository;
use InvalidArgumentException;
use PDO;
use Smarty;

final class ArticleApiController
{
    public function index(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty, $params);

        try {
            $query = ListQuery::fromArray($_GET);
        } catch (InvalidArgumentException $e) {
            JsonResponse::error('bad_request', $e->getMessage(), 400);
            return;
        }

        $repo = new ArticleRepository($pdo);
        $result = $repo->listPublished(null, $query);

        JsonResponse::send([
            'data' => $result['items'],
            'meta' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'per_page' => $result['per_page'],
            ],
        ]);
    }

    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty);
        $slug = (string) ($params['slug'] ?? '');
        $repo = new ArticleRepository($pdo);
        $article = $repo->findPublishedBySlug($slug);

        if ($article === null) {
            JsonResponse::error('not_found', 'Article not found.', 404);
            return;
        }

        $repo->incrementViews((int) $article['id']);
        $article['views'] = (int) $article['views'] + 1;

        JsonResponse::send(['data' => $article]);
    }

    public function related(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($smarty);
        $slug = (string) ($params['slug'] ?? '');
        $repo = new ArticleRepository($pdo);
        $article = $repo->findPublishedBySlug($slug);

        if ($article === null) {
            JsonResponse::error('not_found', 'Article not found.', 404);
            return;
        }

        JsonResponse::send(['data' => $repo->related($slug, 3)]);
    }
}
