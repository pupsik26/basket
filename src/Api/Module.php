<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Модуль API: только транспортный слой поверх домена. Вся бизнес-логика —
 * в App\Domain, не зависит от Yii.
 */
final class Module extends \yii\base\Module
{
    public $controllerNamespace = 'App\Api\Controllers';
}
