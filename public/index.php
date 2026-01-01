<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Middleware\CorsMiddleware;
use App\Utils\Router;

Config::load();
CorsMiddleware::handle();

require_once __DIR__ . '/../app/routes/api.php';

Router::dispatch();
