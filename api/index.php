<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$publicPath = realpath(__DIR__.'/../public');
$requestedPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$staticPath = realpath($publicPath.'/'.ltrim($requestedPath, '/'));

if (
    $publicPath !== false
    && $staticPath !== false
    && str_starts_with($staticPath, $publicPath.DIRECTORY_SEPARATOR)
    && is_file($staticPath)
    && pathinfo($staticPath, PATHINFO_EXTENSION) !== 'php'
) {
    header('Content-Type: '.(mime_content_type($staticPath) ?: 'application/octet-stream'));
    header('Content-Length: '.filesize($staticPath));
    readfile($staticPath);
    return;
}

$storageDirectories = [
    '/tmp/storage/app/private',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/testing',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($storageDirectories as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

putenv('APP_ENV=production');
putenv('APP_DEBUG=false');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=/tmp/database.sqlite');
putenv('SESSION_DRIVER=file');
putenv('CACHE_STORE=file');
putenv('QUEUE_CONNECTION=sync');
putenv('LOG_CHANNEL=stderr');

$_ENV['APP_ENV'] = 'production';
$_ENV['APP_DEBUG'] = 'false';
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = '/tmp/database.sqlite';
$_ENV['SESSION_DRIVER'] = 'file';
$_ENV['CACHE_STORE'] = 'file';
$_ENV['QUEUE_CONNECTION'] = 'sync';
$_ENV['LOG_CHANNEL'] = 'stderr';

$sourceDatabase = __DIR__.'/../database/database.sqlite';

if (! file_exists('/tmp/database.sqlite') && file_exists($sourceDatabase)) {
    copy($sourceDatabase, '/tmp/database.sqlite');
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

try {
    $app->handleRequest(Request::capture());
} catch (Throwable $exception) {
    error_log('Laravel request failed: '.get_class($exception).': '.$exception->getMessage());
    throw $exception;
}
