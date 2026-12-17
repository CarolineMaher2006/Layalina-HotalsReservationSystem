<?php
declare(strict_types=1);
/** Shared bootstrap for CLI scripts (cron, tests): builds the same DI container as public/index.php, without HTTP/session. */
require __DIR__ . '/bootstrap.php';

use App\Core\{Config, Container, Env};

Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string)Config::get('app.timezone'));
$_SESSION = $_SESSION ?? [];
$container = new Container();
(require BASE_PATH . '/config/container.php')($container);
return $container;
