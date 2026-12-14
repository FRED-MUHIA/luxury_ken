<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

try {
    $app->handleRequest(Request::capture());
} catch (Throwable $exception) {
    $acceptsHtml = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html');
    $isApiRequest = str_starts_with(trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'), 'api/');
    $manifestPath = __DIR__.'/build/manifest.json';

    if (! $acceptsHtml || $isApiRequest || ! is_file($manifestPath)) {
        throw $exception;
    }

    error_log((string) $exception);

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $cssFiles = array_filter([
        $manifest['resources/css/app.css']['file'] ?? null,
        ...($manifest['resources/js/app.js']['css'] ?? []),
    ]);
    $cssFiles = array_values(array_unique($cssFiles));
    $jsFile = $manifest['resources/js/app.js']['file'] ?? null;

    if (! $jsFile) {
        throw $exception;
    }

    http_response_code(200);
    header('Content-Type: text/html; charset=UTF-8');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="description" content="LUXURY clothing and activewear. Discover comfortable layers, elevated essentials and versatile styles made for every day.">';
    echo '<title>LUXURY | Modern essentials</title>';

    foreach ($cssFiles as $cssFile) {
        echo '<link rel="stylesheet" href="/build/'.htmlspecialchars($cssFile, ENT_QUOTES, 'UTF-8').'">';
    }

    echo '</head><body><div id="app"></div>';
    echo '<script type="module" src="/build/'.htmlspecialchars($jsFile, ENT_QUOTES, 'UTF-8').'"></script>';
    echo '</body></html>';
}
