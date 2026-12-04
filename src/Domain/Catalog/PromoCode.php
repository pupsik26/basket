<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

final class PromoCode
{
    public function __construct(
        public readonly string $id,
        public readonly string $code,
        public readonly int $percent,
        public readonly string $from,
        public readonly string $to,
        public readonly ?int $minOrderRub,
    ) {
    }
}
