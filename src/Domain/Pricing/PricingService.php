<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Domain\Cart\CartRequest;
use App\Domain\Catalog\Catalog;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\PromoCode;
use App\Domain\Exception\CartException;
use App\Domain\Time\Clock;
use App\Domain\Time\SystemClock;

/**
 * Ядро расчёта корзины. Не зависит от фреймворка: принимает каталог, часы
 * и нормализованный запрос, возвращает CartCalculation.
 */
final class PricingService
{
    public const PERSONAL_DISCOUNT_PERCENT = 5;

    public function __construct(
        private readonly Catalog $catalog,
        private readonly Clock $clock,
    ) {
    }

    public function calculate(CartRequest $request): CartCalculation
    {
        $method = $this->catalog->deliveryMethod($request->deliveryMethod);
        if ($method === null) {
            throw new CartException(
                'DELIVERY_METHOD_INVALID',
                "Неизвестный способ доставки: {$request->deliveryMethod}",
                422,
            );
        }

        $personalPercent = $request->registered ? self::PERSONAL_DISCOUNT_PERCENT : 0;

        // Фаза 1: акция категории + личная скидка, чтобы вычислить базу для порога промокода.
        /** @var list<array{product: Product, quantity: int, categoryPercent: int}> $interim */
        $interim = [];
        $goodsAfterCategoryPersonal = 0;
        foreach ($request->items as $item) {
            $product = $this->catalog->product($item->productId);
            if ($product === null) {
                throw new CartException('PRODUCT_NOT_FOUND', "Товар не найден: {$item->productId}", 422);
            }
            $categoryPercent = $this->maxCategoryPercent($product);
            $line = $this->computeLine($product, $item->quantity, $categoryPercent, $personalPercent, 0);
            $interim[] = [
                'product' => $product,
                'quantity' => $item->quantity,
                'categoryPercent' => $categoryPercent,
            ];
            $goodsAfterCategoryPersonal += $line->lineTotalRub;
        }

        // Фаза 2: промокод.
        $promoPercent = 0;
        if ($request->promoCode !== null) {
            $promo = $this->catalog->promoCode($request->promoCode);
            if ($promo === null) {
                throw new CartException('PROMO_CODE_NOT_FOUND', 'Промокод не найден', 422);
            }
            if (!$this->isDateActive($promo->from, $promo->to)) {
                throw new CartException('PROMO_CODE_EXPIRED', 'Промокод не действует в текущую дату', 422);
            }
            if ($promo->minOrderRub !== null && $goodsAfterCategoryPersonal < $promo->minOrderRub) {
                throw new CartException(
                    'PROMO_CODE_MIN_ORDER',
                    "Для промокода сумма товаров должна быть не менее {$promo->minOrderRub} ₽",
                    422,
                    ['minOrderRub' => $promo->minOrderRub],
                );
            }
            $promoPercent = $promo->percent;
        }

        // Фаза 3: финальные строки с промокодом и итоги.
        $lines = [];
        $goodsBaseRub = 0;
        $categoryDiscountRub = 0;
        $personalDiscountRub = 0;
        $promoCodeDiscountRub = 0;
        $goodsTotalRub = 0;
        /** @var array<string, int> $entityTotals */
        $entityTotals = [];

        foreach ($interim as $entry) {
            $line = $this->computeLine(
                $entry['product'],
                $entry['quantity'],
                $entry['categoryPercent'],
                $personalPercent,
                $promoPercent,
            );
            $lines[] = $line;

            $goodsBaseRub += $line->baseAmountRub;
            $categoryDiscountRub += $line->categoryDiscount?->amountRub ?? 0;
            $personalDiscountRub += $line->personalDiscount?->amountRub ?? 0;
            $promoCodeDiscountRub += $line->promoCodeDiscount?->amountRub ?? 0;
            $goodsTotalRub += $line->lineTotalRub;

            $entityId = $entry['product']->entityId;
            $entityTotals[$entityId] = ($entityTotals[$entityId] ?? 0) + $line->lineTotalRub;
        }

        // Доставка.
        $free = $method->freeThresholdRub !== null && $goodsTotalRub >= $method->freeThresholdRub;
        $deliveryPriceRub = $free ? 0 : $method->priceRub;

        // Подарок.
        $gift = null;
        if ($goodsTotalRub >= $this->catalog->gift->thresholdRub) {
            $giftProduct = $this->catalog->product($this->catalog->gift->productId);
            $gift = new GiftInfo($this->catalog->gift->productId, $giftProduct?->name, 0);
        }

        $payments = PaymentSplitter::split($entityTotals, $deliveryPriceRub, $this->catalog);
        $totalRub = $goodsTotalRub + $deliveryPriceRub;

        return new CartCalculation(
            $lines,
            $goodsBaseRub,
            $categoryDiscountRub,
            $personalDiscountRub,
            $promoCodeDiscountRub,
            $goodsTotalRub,
            new DeliveryInfo($method->id, $method->name, $deliveryPriceRub, $free),
            $gift,
            $totalRub,
            $payments,
        );
    }

    /**
     * Максимальный процент акций категории, применимых к товару.
     * Акция применяется от самой категории товара и всех её предков; акция скрытой
     * категории не действует. Проценты нескольких акций не суммируются — берётся максимум.
     */
    private function maxCategoryPercent(Product $product): int
    {
        $max = 0;
        $seen = [];

        foreach ($product->categoryIds as $categoryId) {
            $current = $categoryId;
            while ($current !== null) {
                if (isset($seen[$current])) {
                    break;
                }
                $seen[$current] = true;

                $category = $this->catalog->category($current);
                if ($category === null) {
                    break;
                }

                if (!$category->hidden) {
                    foreach ($this->catalog->promosForCategory($current) as $promo) {
                        if ($this->isDateActive($promo->from, $promo->to) && $promo->percent > $max) {
                            $max = $promo->percent;
                        }
                    }
                }

                $current = $category->parentId;
            }
        }

        return $max;
    }

    /**
     * Расчёт одной строки. Скидки применяются последовательно (мультипликативно).
     * Итоговая цена округляется half-up один раз; суммы скидок округляются half-up
     * и реконсилируются так, чтобы baseAmountRub − lineTotalRub = Σ discount.amountRub.
     * Остаток округления относится на последнюю применённую скидку.
     */
    private function computeLine(Product $product, int $quantity, int $categoryPercent, int $personalPercent, int $promoPercent): Line
    {
        $baseRub = $product->priceRub * $quantity;

        $factor = (100 - $categoryPercent) * (100 - $personalPercent) * (100 - $promoPercent);
        $lineTotalRub = Rounding::roundDiv($baseRub * $factor, 1_000_000);

        $categoryRub = $categoryPercent > 0 ? Rounding::roundDiv($baseRub * $categoryPercent, 100) : 0;
        $personalRub = $personalPercent > 0
            ? Rounding::roundDiv($baseRub * (100 - $categoryPercent) * $personalPercent, 10_000)
            : 0;
        $promoRub = $promoPercent > 0
            ? Rounding::roundDiv($baseRub * (100 - $categoryPercent) * (100 - $personalPercent) * $promoPercent, 1_000_000)
            : 0;

        $target = $baseRub - $lineTotalRub;
        $diff = $target - ($categoryRub + $personalRub + $promoRub);
        if ($diff !== 0) {
            if ($promoPercent > 0) {
                $promoRub += $diff;
            } elseif ($personalPercent > 0) {
                $personalRub += $diff;
            } else {
                $categoryRub += $diff;
            }
        }

        return new Line(
            $product->id,
            $product->name,
            $quantity,
            $product->priceRub,
            $baseRub,
            $categoryPercent > 0 ? new LineDiscount($categoryPercent, $categoryRub) : null,
            $personalPercent > 0 ? new LineDiscount($personalPercent, $personalRub) : null,
            $promoPercent > 0 ? new LineDiscount($promoPercent, $promoRub) : null,
            $lineTotalRub,
        );
    }

    private function isDateActive(string $from, string $to): bool
    {
        $today = $this->clock->now()
            ->setTimezone(new \DateTimeZone(SystemClock::TIMEZONE))
            ->format('Y-m-d');

        return $today >= $from && $today <= $to;
    }
}
