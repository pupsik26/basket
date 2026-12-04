<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Юрлицо, от имени которого продаются товары. Заказ делится на несколько платежей —
 * по одному на каждое юрлицо, чьи товары попали в корзину.
 */
final class Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
    ) {
    }
}
