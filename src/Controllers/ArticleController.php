<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\ViewTracker;
use App\Repositories\ArticleRepository;
use PDO;
use Smarty;

final class ArticleController
{
    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $repo = new ArticleRepository($pdo);
        $article = $repo->findPublishedBySlug($slug);

        if ($article === null) {
            http_response_code(404);
            $smarty->assign('page_title', '404 — Not Found');
            $smarty->assign('content_template', '404.tpl');
            $smarty->display('layouts/main.tpl');
            return;
        }

        $articleId = (int) $article['id'];
        $counted = ViewTracker::trackOnce($articleId, static function () use ($repo, $articleId): void {
            $repo->incrementViews($articleId);
        });
        if ($counted) {
            $article['views'] = (int) $article['views'] + 1;
        }

        $related = $repo->related($slug, 3);

        $smarty->assign('page_title', $article['title'] . ' — Blogy.');
        $smarty->assign('article', $article);
        $smarty->assign('related', $related);
        $smarty->assign('content_template', 'article.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
