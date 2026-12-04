<?php

declare(strict_types=1);

return [
    'id' => 'cart-service-console',
    'basePath' => dirname(__DIR__),
    'aliases' => [
        '@data' => dirname(__DIR__) . '/data',
    ],
    'components' => [
        'log' => [
            'traceLevel' => defined('YII_DEBUG') && YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logFile' => '@runtime/logs/console.log',
                    'logVars' => [],
                ],
            ],
        ],
    ],
];
