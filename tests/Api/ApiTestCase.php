<?php

declare(strict_types=1);

namespace App\Tests\Api;

use PHPUnit\Framework\TestCase;
use yii\web\Application;
use yii\web\Response;

abstract class ApiTestCase extends TestCase
{
    protected Application $app;

    protected function setUp(): void
    {
        parent::setUp();

        $config = require __DIR__ . '/../../config/test.php';
        $this->app = new Application($config);
        \Yii::$app = $this->app;
    }

    protected function tearDown(): void
    {
        \Yii::$app = null;
        unset($this->app);
        parent::tearDown();
    }

    /**
     * @param mixed $body
     */
    protected function dispatch(string $method, string $uri, mixed $body = null): Response
    {
        return $this->dispatchRaw($method, $uri, $body === null ? '' : json_encode($body, JSON_UNESCAPED_UNICODE));
    }

    protected function dispatchRaw(string $method, string $uri, string $rawBody): Response
    {
        $_SERVER['REQUEST_METHOD'] = $method;

        $request = $this->app->getRequest();
        $request->setPathInfo($uri);
        $request->setRawBody($rawBody);

        return $this->app->handleRequest($request);
    }
}
