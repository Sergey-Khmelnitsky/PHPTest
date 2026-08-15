<?php

declare(strict_types=1);

use App\Database;

$root = dirname(__DIR__);

if (!class_exists(Database::class)) {
    require $root . '/vendor/autoload.php';
}

$pdo = Database::connection();

$smarty = new Smarty();
$smarty->setTemplateDir($root . '/templates');
$smarty->setCompileDir($root . '/var/smarty/compile');
$smarty->setCacheDir($root . '/var/smarty/cache');
$smarty->setEscapeHtml(true);

return [
    'pdo' => $pdo,
    'smarty' => $smarty,
];
