<?php

declare(strict_types=1);

namespace App\Api\Controllers;

use App\Domain\Exception\CartException;
use Yii;
use yii\web\Controller;
use yii\web\Response;

abstract class ApiController extends Controller
{
    public $enableCsrfValidation = false;

    /**
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status): Response
    {
        $response = Yii::$app->getResponse();
        $response->format = Response::FORMAT_JSON;
        $response->setStatusCode($status);
        $response->data = $data;

        return $response;
    }

    protected function errorResponse(CartException $exception): Response
    {
        $body = [
            'error' => [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
            ],
        ];
        if ($exception->details !== []) {
            $body['error']['details'] = $exception->details;
        }

        return $this->json($body, $exception->httpStatus);
    }

    /**
     * Читает и декодирует JSON-тело запроса.
     *
     * @return array<string, mixed>
     */
    protected function decodeBody(): array
    {
        $raw = Yii::$app->getRequest()->getRawBody();
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new CartException('BAD_REQUEST', 'Тело запроса должно быть корректным JSON-объектом', 400);
        }

        return $data;
    }

    protected function internalError(\Throwable $exception): Response
    {
        Yii::error($exception, __METHOD__);

        return $this->json(['error' => ['code' => 'INTERNAL', 'message' => 'Внутренняя ошибка сервера']], 500);
    }
}
