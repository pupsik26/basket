<?php

declare(strict_types=1);

// Роутер для встроенного сервера PHP (`php -S 127.0.0.1:8080 -t web web/router.php`).
// Существующие файлы (собранный фронт) отдаются напрямую, остальное — на Yii.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
