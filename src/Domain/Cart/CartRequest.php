<?php

declare(strict_types=1);

namespace App\Domain\Cart;

/**
 * Нормализованный запрос на расчёт корзины (после валидации и слияния дублей).
 */
final class CartRequest
{
    /**
     * @param list<CartItem> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $registered,
        public readonly ?string $promoCode,
        public readonly string $deliveryMethod,
    ) {
    }
}
