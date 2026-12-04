<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

final class Product
{
    /**
     * @param list<string> $categoryIds
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $priceRub,
        public readonly string $entityId,
        public readonly array $categoryIds,
    ) {
    }
}
