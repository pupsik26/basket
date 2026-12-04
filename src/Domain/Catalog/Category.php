<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Категория каталога. Иерархия задаётся через parentId.
 * Скрытая категория отключает только свою акцию, но товары из неё продаются.
 */
final class Category
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ?string $parentId,
        public readonly bool $hidden,
    ) {
    }
}
