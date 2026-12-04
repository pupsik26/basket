<?php

declare(strict_types=1);

namespace App\Api\Controllers;

use App\Domain\Cart\CartRequestFactory;
use App\Domain\Exception\CartException;
use App\Domain\Pricing\PricingService;
use App\Domain\Time\SystemClock;
use App\Infrastructure\Catalog\JsonCatalogRepository;
use Yii;
use yii\web\Response;

final class CartController extends ApiController
{
    public function actionCalculate(): Response
    {
        try {
            $data = $this->decodeBody();
            $request = CartRequestFactory::fromArray($data);
            $catalog = (new JsonCatalogRepository(Yii::getAlias('@data/catalog.json')))->load();
            $calculation = (new PricingService($catalog, new SystemClock()))->calculate($request);

            return $this->json($calculation->toArray(), 200);
        } catch (CartException $exception) {
            return $this->errorResponse($exception);
        } catch (\Throwable $exception) {
            return $this->internalError($exception);
        }
    }
}
