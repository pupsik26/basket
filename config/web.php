<?php

declare(strict_types=1);

use App\Api\Module;

$params = require __DIR__ . '/params.php';

return [
    'id' => 'cart-service',
    'name' => 'Cart Service',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@data' => dirname(__DIR__) . '/data',
        '@frontend' => dirname(__DIR__) . '/frontend',
    ],
    'components' => [
        'request' => [
            'enableCookieValidation' => false,
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'charset' => 'UTF-8',
            'formatters' => [
                yii\web\Response::FORMAT_JSON => [
                    'class' => 'yii\web\JsonResponseFormatter',
                    'prettyPrint' => false,
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'POST api/v1/cart/calculate' => 'api/cart/calculate',
                'GET api/v1/catalog' => 'api/catalog/index',
                'GET api/v1/health' => 'api/catalog/health',
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'api/site/error',
        ],
        'log' => [
            'traceLevel' => defined('YII_DEBUG') && YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logFile' => '@runtime/logs/app.log',
                    'logVars' => [],
                ],
            ],
        ],
    ],
    'modules' => [
        'api' => [
            'class' => Module::class,
        ],
    ],
    'params' => $params,
];
