<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Catalog\Catalog;
use App\Infrastructure\Catalog\CatalogBuilder;

/**
 * Фабрика каталога для юнит-тестов: минимальная база, которую можно переопределять
 * через array_replace_recursive.
 */
final class CatalogFactory
{
    /**
     * @param array<string, mixed> $overrides
     */
    public static function build(array $overrides = []): Catalog
    {
        return CatalogBuilder::build(array_replace_recursive(self::base(), $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private static function base(): array
    {
        return [
            'entities' => [
                ['id' => 'e1', 'name' => 'ООО Спорт'],
                ['id' => 'e2', 'name' => 'ООО Мерч'],
            ],
            'categories' => [
                ['id' => 'c1', 'name' => 'Питание', 'parentId' => null, 'hidden' => false],
                ['id' => 'c2', 'name' => 'Протеин', 'parentId' => 'c1', 'hidden' => false],
                ['id' => 'c3', 'name' => 'Аксессуары', 'parentId' => null, 'hidden' => true],
            ],
            'products' => [
                ['id' => 'p1', 'name' => 'Протеин', 'priceRub' => 1000, 'entityId' => 'e1', 'categoryIds' => ['c2']],
                ['id' => 'p2', 'name' => 'Футболка', 'priceRub' => 2000, 'entityId' => 'e2', 'categoryIds' => []],
                ['id' => 'p3', 'name' => 'Шейкер', 'priceRub' => 499, 'entityId' => 'e1', 'categoryIds' => ['c3']],
            ],
            'categoryPromos' => [],
            'promoCodes' => [],
            'delivery' => [
                'methods' => [
                    ['id' => 'standard', 'name' => 'Стандартная', 'priceRub' => 300, 'freeThresholdRub' => 5000],
                    ['id' => 'express', 'name' => 'Экспресс', 'priceRub' => 600, 'freeThresholdRub' => null],
                ],
            ],
            'gift' => ['productId' => 'p2', 'thresholdRub' => 10000],
        ];
    }
}
