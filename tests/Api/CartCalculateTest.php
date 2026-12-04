<?php

declare(strict_types=1);

namespace App\Tests\Api;

final class CartCalculateTest extends ApiTestCase
{
    public function testSuccessfulCalculation(): void
    {
        $response = $this->dispatch('POST', 'api/v1/cart/calculate', [
            'customer' => ['registered' => true],
            'promoCode' => 'SPORT10',
            'deliveryMethod' => 'standard',
            'items' => [
                ['productId' => 'p1', 'quantity' => 2],
            ],
        ]);

        $this->assertSame(200, $response->getStatusCode());

        $data = $response->data;
        $line = $data['lines'][0];
        $this->assertSame('p1', $line['productId']);
        $this->assertSame('Протеин 1 кг', $line['name']);
        $this->assertSame(2, $line['quantity']);
        $this->assertSame(1999, $line['unitPriceRub']);
        $this->assertSame(3998, $line['baseAmountRub']);
        $this->assertSame(600, $line['categoryDiscount']['amountRub']);
        $this->assertSame(170, $line['personalDiscount']['amountRub']);
        $this->assertSame(322, $line['promoCodeDiscount']['amountRub']);
        $this->assertSame(2906, $line['lineTotalRub']);

        $summary = $data['summary'];
        $this->assertSame(3998, $summary['goodsBaseRub']);
        $this->assertSame(600, $summary['categoryDiscountRub']);
        $this->assertSame(170, $summary['personalDiscountRub']);
        $this->assertSame(322, $summary['promoCodeDiscountRub']);
        $this->assertSame(2906, $summary['goodsTotalRub']);
        $this->assertSame(['method' => 'standard', 'name' => 'Стандартная', 'priceRub' => 300, 'free' => false], $summary['delivery']);
        $this->assertNull($summary['gift']);
        $this->assertSame(3206, $summary['totalRub']);
        $this->assertSame([['entityId' => 'e1', 'entityName' => 'ООО СпортПит', 'amountRub' => 3206]], $summary['payments']);
    }

    public function testFreeDeliveryAndGift(): void
    {
        $response = $this->dispatch('POST', 'api/v1/cart/calculate', [
            'deliveryMethod' => 'standard',
            'items' => [
                ['productId' => 'p5', 'quantity' => 3],
            ],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $summary = $response->data['summary'];

        // 3 × 2999 = 8997 — выше порога бесплатной доставки (5000) и подарка (6000).
        $this->assertSame(8997, $summary['goodsTotalRub']);
        $this->assertTrue($summary['delivery']['free']);
        $this->assertSame(0, $summary['delivery']['priceRub']);
        $this->assertNotNull($summary['gift']);
        $this->assertSame('p_gift', $summary['gift']['productId']);
        $this->assertSame(0, $summary['gift']['priceRub']);
        $this->assertSame(8997, $summary['totalRub']);
    }

    public function testProductNotFound(): void
    {
        $response = $this->dispatch('POST', 'api/v1/cart/calculate', [
            'deliveryMethod' => 'standard',
            'items' => [['productId' => 'ghost', 'quantity' => 1]],
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('PRODUCT_NOT_FOUND', $response->data['error']['code']);
    }

    public function testEmptyCart(): void
    {
        $response = $this->dispatch('POST', 'api/v1/cart/calculate', [
            'deliveryMethod' => 'standard',
            'items' => [],
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('EMPTY_CART', $response->data['error']['code']);
    }

    public function testInvalidPromoCode(): void
    {
        $response = $this->dispatch('POST', 'api/v1/cart/calculate', [
            'promoCode' => 'NOPE',
            'deliveryMethod' => 'standard',
            'items' => [['productId' => 'p1', 'quantity' => 1]],
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('PROMO_CODE_NOT_FOUND', $response->data['error']['code']);
    }

    public function testMalformedJson(): void
    {
        $response = $this->dispatchRaw('POST', 'api/v1/cart/calculate', '{not valid json');

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('BAD_REQUEST', $response->data['error']['code']);
    }

    public function testUnknownRouteIs404(): void
    {
        $this->expectException(\yii\web\NotFoundHttpException::class);
        $this->dispatch('GET', 'api/v1/unknown');
    }
}
