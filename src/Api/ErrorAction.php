<?php

declare(strict_types=1);

namespace App\Api;

use App\Domain\Exception\CartException;
use Yii;
use yii\web\ErrorAction as YiiErrorAction;

/**
 * Обработчик ошибок маршрутизации и неожиданных исключений (404, 405, 500).
 * Бизнес-ошибки CartException обрабатываются в контроллерах и сюда не попадают,
 * но на всякий случай маппятся и здесь.
 */
final class ErrorAction extends YiiErrorAction
{
    /**
     * @return array<string, mixed>
     */
    public function run()
    {
        $exception = Yii::$app->getErrorHandler()->exception;

        $status = 500;
        $code = 'INTERNAL';
        $message = 'Внутренняя ошибка сервера';

        if ($exception instanceof CartException) {
            $status = $exception->httpStatus;
            $code = $exception->errorCode;
            $message = $exception->getMessage();
        } elseif ($exception instanceof \yii\web\BadRequestHttpException) {
            $status = 400;
            $code = 'BAD_REQUEST';
            $message = 'Некорректный запрос';
        } elseif ($exception instanceof \yii\web\NotFoundHttpException) {
            $status = 404;
            $code = 'NOT_FOUND';
            $message = 'Ресурс не найден';
        } elseif ($exception instanceof \yii\web\MethodNotAllowedHttpException) {
            $status = 405;
            $code = 'METHOD_NOT_ALLOWED';
            $message = 'Метод не поддерживается';
        }

        Yii::$app->getResponse()->setStatusCode($status);

        return ['error' => ['code' => $code, 'message' => $message]];
    }
}
