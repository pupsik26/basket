<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Cart\CartItem;
use App\Domain\Cart\CartRequest;
use App\Domain\Exception\CartException;
use App\Domain\Pricing\CartCalculation;
use App\Domain\Pricing\PricingService;
use App\Tests\Support\CatalogFactory;
use App\Tests\Support\FixedClock;
use PHPUnit\Framework\TestCase;

final class PricingServiceTest extends TestCase
{
    public const TODAY = '2026-12-04';

    public function testNoDiscounts(): void
    {
        $calc = $this->calculate([['p2', 2]], false, null, 'standard');

        $this->assertSame(4000, $calc->goodsBaseRub);
        $this->assertSame(4000, $calc->goodsTotalRub);
        $this->assertSame(300, $calc->delivery->priceRub);
        $this->assertFalse($calc->delivery->free);
        $this->assertNull($calc->gift);
        $this->assertSame(4300, $calc->totalRub);
        $this->assertPayment($calc, 'e2', 4300);
    }

    public function testPersonalDiscount(): void
    {
        $calc = $this->calculate([['p2', 1]], true, null, 'standard');

        $line = $calc->lines[0];
        $this->assertSame(1900, $line->lineTotalRub);
        $this->assertNotNull($line->personalDiscount);
        $this->assertSame(5, $line->personalDiscount->percent);
        $this->assertSame(100, $line->personalDiscount->amountRub);
        $this->assertSame(100, $calc->personalDiscountRub);
    }

    public function testCategoryPromoInheritedFromParent(): void
    {
        $calc = $this->calculate([['p1', 1]], false, null, 'standard', [
            'categoryPromos' => [
                ['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]);

        $line = $calc->lines[0];
        $this->assertSame(900, $line->lineTotalRub);
        $this->assertSame(10, $line->categoryDiscount->percent);
        $this->assertSame(100, $line->categoryDiscount->amountRub);
    }

    public function testCategoryPromoMaxNotSum(): void
    {
        $calc = $this->calculate([['p1', 1]], false, null, 'standard', [
            'categoryPromos' => [
                ['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
                ['id' => 'cp2', 'categoryId' => 'c2', 'percent' => 15, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]);

        $line = $calc->lines[0];
        $this->assertSame(850, $line->lineTotalRub);
        $this->assertSame(15, $line->categoryDiscount->percent);
        $this->assertSame(150, $line->categoryDiscount->amountRub);
    }

    public function testHiddenCategoryPromoInactiveButProductSold(): void
    {
        $calc = $this->calculate([['p3', 1]], false, null, 'standard', [
            'categoryPromos' => [
                ['id' => 'cp3', 'categoryId' => 'c3', 'percent' => 20, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]);

        $line = $calc->lines[0];
        $this->assertSame('p3', $line->productId);
        $this->assertNull($line->categoryDiscount);
        $this->assertSame(499, $line->lineTotalRub);
    }

    public function testHiddenParentPromoInactive(): void
    {
        $calc = $this->calculate([['p1', 1]], false, null, 'standard', [
            'categories' => [
                ['id' => 'c1', 'name' => 'Питание', 'parentId' => null, 'hidden' => true],
                ['id' => 'c2', 'name' => 'Протеин', 'parentId' => 'c1', 'hidden' => false],
                ['id' => 'c3', 'name' => 'Аксессуары', 'parentId' => null, 'hidden' => true],
            ],
            'categoryPromos' => [
                ['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]);

        $this->assertNull($calc->lines[0]->categoryDiscount);
        $this->assertSame(1000, $calc->lines[0]->lineTotalRub);
    }

    public function testRoundingHalfUp(): void
    {
        $calc = $this->calculate([['p1', 1]], false, null, 'standard', [
            'products' => [
                ['id' => 'p1', 'name' => 'Протеин', 'priceRub' => 1999, 'entityId' => 'e1', 'categoryIds' => ['c2']],
                ['id' => 'p2', 'name' => 'Футболка', 'priceRub' => 2000, 'entityId' => 'e2', 'categoryIds' => []],
                ['id' => 'p3', 'name' => 'Шейкер', 'priceRub' => 499, 'entityId' => 'e1', 'categoryIds' => ['c3']],
            ],
            'categoryPromos' => [
                ['id' => 'cp2', 'categoryId' => 'c2', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]);

        $line = $calc->lines[0];
        $this->assertSame(1799, $line->lineTotalRub);
        $this->assertSame(200, $line->categoryDiscount->amountRub);
        $this->assertSame(1999, $line->lineTotalRub + $line->categoryDiscount->amountRub);
    }

    public function testSequentialDiscountsAndLineEquation(): void
    {
        $calc = $this->calculate([['p1', 1]], true, 'SALE10', 'standard', [
            'products' => [
                ['id' => 'p1', 'name' => 'Протеин', 'priceRub' => 1999, 'entityId' => 'e1', 'categoryIds' => ['c2']],
                ['id' => 'p2', 'name' => 'Футболка', 'priceRub' => 2000, 'entityId' => 'e2', 'categoryIds' => []],
                ['id' => 'p3', 'name' => 'Шейкер', 'priceRub' => 499, 'entityId' => 'e1', 'categoryIds' => ['c3']],
            ],
            'categoryPromos' => [
                ['id' => 'cp2', 'categoryId' => 'c2', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
            'promoCodes' => [
                ['id' => 'pc', 'code' => 'SALE10', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31', 'minOrderRub' => null],
            ],
        ]);

        $line = $calc->lines[0];
        $this->assertSame(1538, $line->lineTotalRub);
        $this->assertSame(200, $line->categoryDiscount->amountRub);
        $this->assertSame(90, $line->personalDiscount->amountRub);
        $this->assertSame(171, $line->promoCodeDiscount->amountRub);

        // Уравнение строки: база − итог = сумма скидок.
        $this->assertSame(
            $line->baseAmountRub - $line->lineTotalRub,
            $line->categoryDiscount->amountRub + $line->personalDiscount->amountRub + $line->promoCodeDiscount->amountRub,
        );
    }

    public function testPromoCodeNotFound(): void
    {
        $this->assertCartError('PROMO_CODE_NOT_FOUND', fn () => $this->calculate([['p2', 1]], false, 'NOPE'));
    }

    public function testPromoCodeExpired(): void
    {
        $this->assertCartError('PROMO_CODE_EXPIRED', fn () => $this->calculate([['p2', 1]], false, 'SALE10', 'standard', [
            'promoCodes' => [
                ['id' => 'pc', 'code' => 'SALE10', 'percent' => 10, 'from' => '2020-01-01', 'to' => '2020-12-31', 'minOrderRub' => null],
            ],
        ]));
    }

    public function testPromoCodeMinOrder(): void
    {
        $this->assertCartError('PROMO_CODE_MIN_ORDER', fn () => $this->calculate([['p2', 1]], false, 'SALE10', 'standard', [
            'promoCodes' => [
                ['id' => 'pc', 'code' => 'SALE10', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31', 'minOrderRub' => 5000],
            ],
        ]));
    }

    public function testPromoCodeMinOrderSatisfied(): void
    {
        $calc = $this->calculate([['p2', 3]], false, 'SALE10', 'standard', [
            'promoCodes' => [
                ['id' => 'pc', 'code' => 'SALE10', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31', 'minOrderRub' => 5000],
            ],
        ]);

        $this->assertSame(5400, $calc->goodsTotalRub);
    }

    public function testPromoDateBoundariesInclusive(): void
    {
        $promo = [['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-10']];

        $this->assertSame(900, $this->calculate([['p1', 1]], false, null, 'standard', ['categoryPromos' => $promo], '2026-12-01')->lines[0]->lineTotalRub);
        $this->assertSame(900, $this->calculate([['p1', 1]], false, null, 'standard', ['categoryPromos' => $promo], '2026-12-10')->lines[0]->lineTotalRub);
        $this->assertSame(1000, $this->calculate([['p1', 1]], false, null, 'standard', ['categoryPromos' => $promo], '2026-11-30')->lines[0]->lineTotalRub);
        $this->assertSame(1000, $this->calculate([['p1', 1]], false, null, 'standard', ['categoryPromos' => $promo], '2026-12-11')->lines[0]->lineTotalRub);
    }

    public function testFreeDeliveryThreshold(): void
    {
        $calc = $this->calculate([['p2', 3]], false, null, 'standard');

        $this->assertSame(6000, $calc->goodsTotalRub);
        $this->assertTrue($calc->delivery->free);
        $this->assertSame(0, $calc->delivery->priceRub);
        $this->assertSame(6000, $calc->totalRub);
    }

    public function testExpressNeverFree(): void
    {
        $calc = $this->calculate([['p2', 3]], false, null, 'express');

        $this->assertFalse($calc->delivery->free);
        $this->assertSame(600, $calc->delivery->priceRub);
        $this->assertSame(6600, $calc->totalRub);
    }

    public function testGiftPresentAtThreshold(): void
    {
        $calc = $this->calculate([['p2', 5]], false, null, 'standard');

        $this->assertNotNull($calc->gift);
        $this->assertSame('p2', $calc->gift->productId);
        $this->assertSame(0, $calc->gift->priceRub);
        $this->assertSame(10000, $calc->totalRub);
    }

    public function testGiftAbsentBelowThreshold(): void
    {
        $calc = $this->calculate([['p2', 4]], false, null, 'standard');

        $this->assertNull($calc->gift);
    }

    public function testPaymentsSplitProportionallyWithDelivery(): void
    {
        $calc = $this->calculate([['p1', 1], ['p2', 1]], false, null, 'standard');

        // goods: e1=1000, e2=2000; delivery 300 → e1=100, e2=200.
        $this->assertSame(3000, $calc->goodsTotalRub);
        $this->assertSame(300, $calc->delivery->priceRub);
        $this->assertSame(3300, $calc->totalRub);
        $this->assertPayment($calc, 'e1', 1100);
        $this->assertPayment($calc, 'e2', 2200);
    }

    public function testProductNotFound(): void
    {
        $this->assertCartError('PRODUCT_NOT_FOUND', fn () => $this->calculate([['nope', 1]]));
    }

    public function testDeliveryMethodInvalid(): void
    {
        $this->assertCartError('DELIVERY_METHOD_INVALID', fn () => $this->calculate([['p2', 1]], false, null, 'rocket'));
    }

    /**
     * @param list<array{0: string, 1: int}> $items
     * @param array<string, mixed>            $overrides
     */
    private function calculate(
        array $items,
        bool $registered = false,
        ?string $promo = null,
        string $delivery = 'standard',
        array $overrides = [],
        string $today = self::TODAY,
    ): CartCalculation {
        $service = new PricingService(CatalogFactory::build($overrides), new FixedClock($today));

        $cartItems = array_map(static fn (array $item): CartItem => new CartItem($item[0], $item[1]), $items);

        return $service->calculate(new CartRequest($cartItems, $registered, $promo, $delivery));
    }

    private function assertCartError(string $code, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Ожидалась CartException с кодом $code");
        } catch (CartException $exception) {
            $this->assertSame($code, $exception->errorCode);
        }
    }

    private function assertPayment(CartCalculation $calc, string $entityId, int $amountRub): void
    {
        foreach ($calc->payments as $payment) {
            if ($payment->entityId === $entityId) {
                $this->assertSame($amountRub, $payment->amountRub, "Платёж $entityId");

                return;
            }
        }
        $this->fail("Не найден платёж для сущности $entityId");
    }
}
