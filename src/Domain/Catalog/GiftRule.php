<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Правило подарка: если сумма товаров после скидок достигает thresholdRub,
 * к заказу прикладывается товар productId (цена 0, в платежи не входит).
 */
final class GiftRule
{
    public function __construct(
        public readonly string $productId,
        public readonly int $thresholdRub,
    ) {
    }
}
