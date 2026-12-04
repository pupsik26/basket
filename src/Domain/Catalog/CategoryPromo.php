<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Процентная акция категории, действующая в заданном диапазоне дат (включительно).
 * Распространяется и на вложенные категории. Скрытая категория свою акцию не применяет.
 */
final class CategoryPromo
{
    public function __construct(
        public readonly string $id,
        public readonly string $categoryId,
        public readonly int $percent,
        public readonly string $from,
        public readonly string $to,
    ) {
    }
}
