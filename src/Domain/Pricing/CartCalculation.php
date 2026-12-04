<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * Итог расчёта корзины. Инварианты: goodsTotalRub = Σ lineTotalRub;
 * totalRub = goodsTotalRub + delivery.priceRub; Σ payments.amountRub = totalRub.
 */
final class CartCalculation
{
    /**
     * @param list<Line>    $lines
     * @param list<Payment> $payments
     */
    public function __construct(
        public readonly array $lines,
        public readonly int $goodsBaseRub,
        public readonly int $categoryDiscountRub,
        public readonly int $personalDiscountRub,
        public readonly int $promoCodeDiscountRub,
        public readonly int $goodsTotalRub,
        public readonly DeliveryInfo $delivery,
        public readonly ?GiftInfo $gift,
        public readonly int $totalRub,
        public readonly array $payments,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(static fn (Line $line): array => $line->toArray(), $this->lines),
            'summary' => [
                'goodsBaseRub' => $this->goodsBaseRub,
                'categoryDiscountRub' => $this->categoryDiscountRub,
                'personalDiscountRub' => $this->personalDiscountRub,
                'promoCodeDiscountRub' => $this->promoCodeDiscountRub,
                'goodsTotalRub' => $this->goodsTotalRub,
                'delivery' => $this->delivery->toArray(),
                'gift' => $this->gift?->toArray(),
                'totalRub' => $this->totalRub,
                'payments' => array_map(static fn (Payment $p): array => $p->toArray(), $this->payments),
            ],
        ];
    }
}
