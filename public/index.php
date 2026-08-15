<?php

declare(strict_types=1);

use App\Controllers\Api\ArticleApiController;
use App\Controllers\Api\CategoryApiController;
use App\Controllers\ArticleController;
use App\Controllers\CategoryController;
use App\Controllers\HomeController;
use App\ErrorHandler;
use App\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

ErrorHandler::register();

/** @var array{pdo: PDO, smarty: Smarty} $app */
$app = require dirname(__DIR__) . '/src/bootstrap.php';

$pdo = $app['pdo'];
$smarty = $app['smarty'];

$home = new HomeController();
$category = new CategoryController();
$article = new ArticleController();
$categoryApi = new CategoryApiController();
$articleApi = new ArticleApiController();

$router = new Router();
$router->get('/', [$home, 'index']);
$router->get('/category/{slug}', [$category, 'show']);
$router->get('/article/{slug}', [$article, 'show']);

$router->get('/api/categories', [$categoryApi, 'index']);
$router->get('/api/categories/{slug}', [$categoryApi, 'show']);
$router->get('/api/categories/{slug}/articles', [$categoryApi, 'articles']);
$router->get('/api/articles', [$articleApi, 'index']);
$router->get('/api/articles/{slug}', [$articleApi, 'show']);
$router->get('/api/articles/{slug}/related', [$articleApi, 'related']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
    $smarty,
    $pdo
);
