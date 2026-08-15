<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Smarty;
use Throwable;

final class HomeController
{
    public function index(Smarty $smarty, PDO $pdo, array $params = []): void
    {
        $dbOk = false;
        $dbMessage = '';

        try {
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            $dbOk = true;
            $dbMessage = 'Connected, MySQL ' . $version;
        } catch (Throwable $e) {
            $dbMessage = $e->getMessage();
        }

        $smarty->assign('page_title', 'Blogy. — каркас');
        $smarty->assign('db_ok', $dbOk);
        $smarty->assign('db_message', $dbMessage);
        $smarty->assign('content_template', 'home.tpl');
        $smarty->display('layouts/main.tpl');
    }
}
