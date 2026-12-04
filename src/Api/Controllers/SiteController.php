<?php

declare(strict_types=1);

namespace App\Api\Controllers;

use App\Api\ErrorAction;
use yii\web\Controller;

final class SiteController extends Controller
{
    /**
     * @return array<string, array<string, string>>
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
        ];
    }
}
