<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\ListQuery;
use App\Repositories\ArticleRepository;
use App\Repositories\CategoryRepository;
use InvalidArgumentException;
use PDO;
use Smarty;

final class CategoryController
{
    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $categories = new CategoryRepository($pdo);
        $category = $categories->findBySlug($slug);

        if ($category === null) {
            http_response_code(404);
            $smarty->assign('page_title', '404 — Not Found');
            $smarty->assign('content_template', '404.tpl');
            $smarty->display('layouts/main.tpl');
            return;
        }

        try {
            $query = ListQuery::fromArray($_GET);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $smarty->assign('page_title', '400 — Bad Request');
            $smarty->assign('error_message', $e->getMessage());
            $smarty->assign('content_template', '400.tpl');
            $smarty->display('layouts/main.tpl');
            return;
        }

        $articles = new ArticleRepository($pdo);
        $result = $articles->listPublished($slug, $query);
        $totalPages = max(1, (int) ceil($result['total'] / $result['per_page']));

        $smarty->assign('page_title', $category['name'] . ' — Blogy.');
        $smarty->assign('category', $category);
        $smarty->assign('articles', $result['items']);
        $smarty->assign('sort', $query->sort);
        $smarty->assign('order', $query->order);
        $smarty->assign('page', $result['page']);
        $smarty->assign('per_page', $result['per_page']);
        $smarty->assign('total', $result['total']);
        $smarty->assign('total_pages', $totalPages);
        $smarty->assign('content_template', 'category.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
