<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Smarty;

final class ArticleController
{
    public function show(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        $slug = $params['slug'] ?? '';

        $smarty->assign('page_title', 'Article: ' . $slug);
        $smarty->assign('slug', $slug);
        $smarty->assign('content_template', 'article.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
