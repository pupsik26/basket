<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

final class DeliveryMethod
{
    /**
     * freeThresholdRub — сумма товаров (после скидок, без доставки), начиная с которой
     * доставка бесплатна. null означает, что способ никогда не бывает бесплатным (экспресс).
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $priceRub,
        public readonly ?int $freeThresholdRub,
    ) {
    }
}
