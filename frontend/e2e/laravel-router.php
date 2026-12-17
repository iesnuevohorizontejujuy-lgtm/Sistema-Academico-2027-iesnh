<?php

$publicPath = realpath(__DIR__.'/../../backend/public');
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($requestPath !== '/' && is_file($publicPath.$requestPath)) {
    return false;
}

require $publicPath.'/index.php';
