<?php

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$staticFile = __DIR__ . $path;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($path === '/' || $path === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    return;
}

if ($path !== '/' && is_file($staticFile)) {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';

use App\App;
use App\Support\Database;
use App\Support\Request;

(new App(new Database()))->handle(Request::capture());
