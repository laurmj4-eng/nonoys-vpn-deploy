<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
 * Vercel serverless entrypoint.
 *
 * The deployment filesystem is read-only; only /tmp is writable. Point
 * Laravel's compiled views and framework caches at /tmp so admin pages and
 * health checks render without touching storage/. Project env vars take
 * precedence; these are fallbacks for local `vercel dev`-style runs.
 */
$tmp = '/tmp';
foreach (['views', 'cache'] as $dir) {
    if (! is_dir($tmp.'/'.$dir)) {
        @mkdir($tmp.'/'.$dir, 0775, true);
    }
}

$tmpDefaults = [
    'VIEW_COMPILED_PATH' => $tmp.'/views',
    'APP_CONFIG_CACHE' => $tmp.'/cache/config.php',
    'APP_ROUTES_CACHE' => $tmp.'/cache/routes-v7.php',
    'APP_EVENTS_CACHE' => $tmp.'/cache/events.php',
    'APP_SERVICES_CACHE' => $tmp.'/cache/services.php',
    'APP_PACKAGES_CACHE' => $tmp.'/cache/packages.php',
];
foreach ($tmpDefaults as $key => $value) {
    if (getenv($key) === false || getenv($key) === '') {
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

require __DIR__.'/../vendor/autoload.php';

/*
 * vercel-php runs this file as the PHP built-in router at /api/index.php.
 * Symfony's Request then sees /api as the base URL and strips it from the
 * path, turning /api/v1/update into /v1/update (404). Normalize to the normal
 * public front controller so routes resolve unchanged, including /api/*.
 */
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
