<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Smarty;

final class CategoryController
{
    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        $slug = $params['slug'] ?? '';

        $smarty->assign('page_title', 'Category: ' . $slug);
        $smarty->assign('slug', $slug);
        $smarty->assign('content_template', 'category.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
