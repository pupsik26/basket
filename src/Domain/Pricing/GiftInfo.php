<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

final class GiftInfo
{
    public function __construct(
        public readonly string $productId,
        public readonly ?string $name,
        public readonly int $priceRub,
    ) {
    }

    /**
     * @return array{productId: string, name: ?string, priceRub: int}
     */
    public function toArray(): array
    {
        return [
            'productId' => $this->productId,
            'name' => $this->name,
            'priceRub' => $this->priceRub,
        ];
    }
}
