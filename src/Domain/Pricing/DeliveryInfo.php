<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

final class DeliveryInfo
{
    public function __construct(
        public readonly string $methodId,
        public readonly string $name,
        public readonly int $priceRub,
        public readonly bool $free,
    ) {
    }

    /**
     * @return array{method: string, name: string, priceRub: int, free: bool}
     */
    public function toArray(): array
    {
        return [
            'method' => $this->methodId,
            'name' => $this->name,
            'priceRub' => $this->priceRub,
            'free' => $this->free,
        ];
    }
}
