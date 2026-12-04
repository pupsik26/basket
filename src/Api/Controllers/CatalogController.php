<?php

declare(strict_types=1);

namespace App\Api\Controllers;

use App\Infrastructure\Catalog\JsonCatalogRepository;
use Yii;
use yii\web\Response;

final class CatalogController extends ApiController
{
    public function actionIndex(): Response
    {
        try {
            $catalog = (new JsonCatalogRepository(Yii::getAlias('@data/catalog.json')))->load();

            return $this->json($catalog->toPublicArray(), 200);
        } catch (\Throwable $exception) {
            return $this->internalError($exception);
        }
    }

    public function actionHealth(): Response
    {
        return $this->json(['status' => 'ok', 'time' => date('c')], 200);
    }
}
