<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ArticleRepository;
use App\Repositories\CategoryRepository;
use PDO;
use Smarty;

final class HomeController
{
    public function index(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        unset($params);

        $categories = new CategoryRepository($pdo);
        $articles = new ArticleRepository($pdo);

        $categoryList = $categories->listWithPublishedArticles();
        $ids = array_map(static fn (array $c): int => $c['id'], $categoryList);
        $byCategory = $articles->latestPublishedByCategoryIds($ids, 3);

        $sections = [];
        foreach ($categoryList as $category) {
            $sections[] = [
                'category' => $category,
                'articles' => $byCategory[$category['id']] ?? [],
            ];
        }

        $smarty->assign('page_title', 'Blogy.');
        $smarty->assign('sections', $sections);
        $smarty->assign('content_template', 'home.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
