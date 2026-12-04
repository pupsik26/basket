<?php

declare(strict_types=1);

namespace App\Domain\Cart;

final class CartItem
{
    public function __construct(
        public readonly string $productId,
        public readonly int $quantity,
    ) {
    }
}
