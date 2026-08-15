<?php

declare(strict_types=1);

use App\Controllers\ArticleController;
use App\Controllers\CategoryController;
use App\Controllers\HomeController;
use App\Router;

/** @var array{pdo: PDO, smarty: Smarty} $app */
$app = require dirname(__DIR__) . '/src/bootstrap.php';

$pdo = $app['pdo'];
$smarty = $app['smarty'];

$home = new HomeController();
$category = new CategoryController();
$article = new ArticleController();

$router = new Router();
$router->get('/', [$home, 'index']);
$router->get('/category/{slug}', [$category, 'show']);
$router->get('/article/{slug}', [$article, 'show']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
    $smarty,
    $pdo
);
