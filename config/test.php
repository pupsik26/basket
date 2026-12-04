<?php

declare(strict_types=1);

// Конфигурация для тестов: без записи логов в файлы.
$config = require __DIR__ . '/web.php';

$config['components']['log'] = [
    'traceLevel' => 0,
    'targets' => [],
];

return $config;
