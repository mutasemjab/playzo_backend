<?php

// Only serve the project's public assets when using artisan serve.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/assets/[a-z0-9_/-]+\.(css|js|svg|webp|png|jpe?g|woff2?|ttf)$#i', $path, $match)
    && is_file(__DIR__.$path)) {
    $mime = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'ttf' => 'font/ttf'];
    header('Content-Type: '.($mime[$match[1]] ?? mime_content_type(__DIR__.$path)));
    header('Cache-Control: public, max-age=3600');
    readfile(__DIR__.$path);

    return;
}

require __DIR__.'/index.php';
