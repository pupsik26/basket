<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

final class Line
{
    public function __construct(
        public readonly string $productId,
        public readonly string $name,
        public readonly int $quantity,
        public readonly int $unitPriceRub,
        public readonly int $baseAmountRub,
        public readonly ?LineDiscount $categoryDiscount,
        public readonly ?LineDiscount $personalDiscount,
        public readonly ?LineDiscount $promoCodeDiscount,
        public readonly int $lineTotalRub,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'productId' => $this->productId,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unitPriceRub' => $this->unitPriceRub,
            'baseAmountRub' => $this->baseAmountRub,
            'categoryDiscount' => $this->categoryDiscount?->toArray(),
            'personalDiscount' => $this->personalDiscount?->toArray(),
            'promoCodeDiscount' => $this->promoCodeDiscount?->toArray(),
            'lineTotalRub' => $this->lineTotalRub,
        ];
    }
}
