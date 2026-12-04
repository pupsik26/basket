<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Exception\CatalogSchemaException;
use App\Infrastructure\Catalog\CatalogBuilder;
use App\Tests\Support\CatalogFactory;
use PHPUnit\Framework\TestCase;

final class CatalogBuilderTest extends TestCase
{
    public function testValidCatalogBuilds(): void
    {
        $catalog = CatalogFactory::build();

        $this->assertSame(2, count($catalog->entities));
        $this->assertNotNull($catalog->product('p1'));
        $this->assertNotNull($catalog->category('c2'));
        $this->assertNotNull($catalog->deliveryMethod('standard'));
    }

    public function testDuplicateEntityId(): void
    {
        $this->expectSchemaError($this->good([
            'entities' => [
                ['id' => 'e1', 'name' => 'A'],
                ['id' => 'e1', 'name' => 'B'],
            ],
        ]));
    }

    public function testProductUnknownEntity(): void
    {
        $this->expectSchemaError($this->good([
            'products' => [
                ['id' => 'p1', 'name' => 'X', 'priceRub' => 100, 'entityId' => 'ghost', 'categoryIds' => []],
            ],
        ]));
    }

    public function testProductUnknownCategory(): void
    {
        $this->expectSchemaError($this->good([
            'products' => [
                ['id' => 'p1', 'name' => 'X', 'priceRub' => 100, 'entityId' => 'e1', 'categoryIds' => ['ghost']],
            ],
        ]));
    }

    public function testCategoryCycle(): void
    {
        $this->expectSchemaError($this->good([
            'categories' => [
                ['id' => 'c1', 'name' => 'A', 'parentId' => 'c2', 'hidden' => false],
                ['id' => 'c2', 'name' => 'B', 'parentId' => 'c1', 'hidden' => false],
            ],
        ]));
    }

    public function testInvalidDate(): void
    {
        $this->expectSchemaError($this->good([
            'categoryPromos' => [
                ['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 10, 'from' => 'not-a-date', 'to' => '2026-12-31'],
            ],
        ]));
    }

    public function testPercentOutOfRange(): void
    {
        $this->expectSchemaError($this->good([
            'categoryPromos' => [
                ['id' => 'cp1', 'categoryId' => 'c1', 'percent' => 150, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]));
    }

    public function testGiftUnknownProduct(): void
    {
        $this->expectSchemaError($this->good([
            'gift' => ['productId' => 'ghost', 'thresholdRub' => 100],
        ]));
    }

    public function testMissingSection(): void
    {
        $data = $this->good();
        unset($data['delivery']);
        $this->expectSchemaError($data);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function good(array $overrides = []): array
    {
        return array_replace_recursive($this->base(), $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function base(): array
    {
        return [
            'entities' => [
                ['id' => 'e1', 'name' => 'A'],
            ],
            'categories' => [
                ['id' => 'c1', 'name' => 'Cat', 'parentId' => null, 'hidden' => false],
            ],
            'products' => [
                ['id' => 'p1', 'name' => 'Prod', 'priceRub' => 100, 'entityId' => 'e1', 'categoryIds' => ['c1']],
            ],
            'categoryPromos' => [],
            'promoCodes' => [],
            'delivery' => [
                'methods' => [
                    ['id' => 'standard', 'name' => 'Стандартная', 'priceRub' => 300, 'freeThresholdRub' => null],
                ],
            ],
            'gift' => ['productId' => 'p1', 'thresholdRub' => 1000],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function expectSchemaError(array $data): void
    {
        $this->expectException(CatalogSchemaException::class);
        CatalogBuilder::build($data);
    }
}
