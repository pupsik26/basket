<?php

declare(strict_types=1);

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Catalog;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryPromo;
use App\Domain\Catalog\DeliveryMethod;
use App\Domain\Catalog\Entity;
use App\Domain\Catalog\GiftRule;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\PromoCode;
use App\Domain\Exception\CatalogSchemaException;

/**
 * Собирает Catalog из массива с полной валидацией схемы. Любое нарушение
 * выбрасывает CatalogSchemaException (fail fast на этапе загрузки конфигурации).
 */
final class CatalogBuilder
{
    /**
     * @param array<string, mixed> $data
     */
    public static function build(array $data): Catalog
    {
        $entities = self::buildEntities(self::requireList($data, 'entities'));
        $entityIds = array_fill_keys(array_map(static fn (Entity $e): string => $e->id, $entities), true);

        $categories = self::buildCategories(self::requireList($data, 'categories'));
        $categoryIds = array_fill_keys(array_map(static fn (Category $c): string => $c->id, $categories), true);
        self::assertNoCategoryCycles($categories, $categoryIds);

        $products = self::buildProducts(self::requireList($data, 'products'), $entityIds, $categoryIds);
        $productIds = array_fill_keys(array_map(static fn (Product $p): string => $p->id, $products), true);

        $categoryPromos = self::buildCategoryPromos(self::requireList($data, 'categoryPromos'), $categoryIds);
        $promoCodes = self::buildPromoCodes(self::requireList($data, 'promoCodes'));
        $deliveryMethods = self::buildDeliveryMethods($data['delivery'] ?? null);
        $gift = self::buildGift($data['gift'] ?? null, $productIds);

        return new Catalog(
            $entities,
            $categories,
            $products,
            $categoryPromos,
            $promoCodes,
            $deliveryMethods,
            $gift,
        );
    }

    /**
     * @param list<array<string, mixed>> $list
     *
     * @return list<Entity>
     */
    private static function buildEntities(array $list): array
    {
        $seen = [];
        $result = [];
        foreach ($list as $i => $raw) {
            $path = "entities[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id сущности: $id");
            }
            $seen[$id] = true;
            $result[] = new Entity($id, self::string($raw, 'name', "$path.name", true));
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $list
     *
     * @return list<Category>
     */
    private static function buildCategories(array $list): array
    {
        $seen = [];
        $result = [];
        foreach ($list as $i => $raw) {
            $path = "categories[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id категории: $id");
            }
            $seen[$id] = true;
            $parentId = isset($raw['parentId']) && $raw['parentId'] !== null
                ? self::string($raw, 'parentId', "$path.parentId", true)
                : null;
            if ($parentId === $id) {
                throw new CatalogSchemaException("Категория $id не может быть родителем самой себя");
            }
            $result[] = new Category($id, self::string($raw, 'name', "$path.name", true), $parentId, (bool) ($raw['hidden'] ?? false));
        }

        return $result;
    }

    /**
     * @param list<Category>         $categories
     * @param array<string, true>    $categoryIds
     */
    private static function assertNoCategoryCycles(array $categories, array $categoryIds): void
    {
        $byId = [];
        foreach ($categories as $category) {
            $byId[$category->id] = $category;
        }
        foreach ($categories as $category) {
            if ($category->parentId !== null && !isset($categoryIds[$category->parentId])) {
                throw new CatalogSchemaException("Категория {$category->id} ссылается на несуществующего родителя {$category->parentId}");
            }
            $visited = [];
            $current = $category;
            while ($current->parentId !== null) {
                if (isset($visited[$current->id])) {
                    throw new CatalogSchemaException("Циклическая иерархия категорий с участием {$current->id}");
                }
                $visited[$current->id] = true;
                $current = $byId[$current->parentId];
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $list
     * @param array<string, true>        $entityIds
     * @param array<string, true>        $categoryIds
     *
     * @return list<Product>
     */
    private static function buildProducts(array $list, array $entityIds, array $categoryIds): array
    {
        $seen = [];
        $result = [];
        foreach ($list as $i => $raw) {
            $path = "products[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id товара: $id");
            }
            $seen[$id] = true;

            $priceRub = self::int($raw, 'priceRub', "$path.priceRub", true);
            if ($priceRub <= 0) {
                throw new CatalogSchemaException("$path.priceRub должен быть больше нуля");
            }

            $entityId = self::string($raw, 'entityId', "$path.entityId", true);
            if (!isset($entityIds[$entityId])) {
                throw new CatalogSchemaException("$path.entityId ссылается на несуществующую сущность $entityId");
            }

            $categoryIdsRaw = $raw['categoryIds'] ?? [];
            if (!is_array($categoryIdsRaw)) {
                throw new CatalogSchemaException("$path.categoryIds должен быть массивом");
            }
            $productCategoryIds = [];
            foreach ($categoryIdsRaw as $j => $categoryId) {
                $categoryId = self::string($categoryIdsRaw, $j, "$path.categoryIds[$j]", true);
                if (!isset($categoryIds[$categoryId])) {
                    throw new CatalogSchemaException("$path.categoryIds[$j] ссылается на несуществующую категорию $categoryId");
                }
                $productCategoryIds[] = $categoryId;
            }

            $result[] = new Product($id, self::string($raw, 'name', "$path.name", true), $priceRub, $entityId, $productCategoryIds);
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $list
     * @param array<string, true>        $categoryIds
     *
     * @return list<CategoryPromo>
     */
    private static function buildCategoryPromos(array $list, array $categoryIds): array
    {
        $seen = [];
        $result = [];
        foreach ($list as $i => $raw) {
            $path = "categoryPromos[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id акции: $id");
            }
            $seen[$id] = true;

            $categoryId = self::string($raw, 'categoryId', "$path.categoryId", true);
            if (!isset($categoryIds[$categoryId])) {
                throw new CatalogSchemaException("$path.categoryId ссылается на несуществующую категорию $categoryId");
            }
            $percent = self::int($raw, 'percent', "$path.percent", true);
            if ($percent < 1 || $percent > 100) {
                throw new CatalogSchemaException("$path.percent должен быть в диапазоне 1..100");
            }
            $from = self::date($raw, 'from', "$path.from");
            $to = self::date($raw, 'to', "$path.to");
            if ($from > $to) {
                throw new CatalogSchemaException("$path.from не может быть позже $path.to");
            }

            $result[] = new CategoryPromo($id, $categoryId, $percent, $from, $to);
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $list
     *
     * @return list<PromoCode>
     */
    private static function buildPromoCodes(array $list): array
    {
        $seen = [];
        $seenCodes = [];
        $result = [];
        foreach ($list as $i => $raw) {
            $path = "promoCodes[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id промокода: $id");
            }
            $seen[$id] = true;

            $code = self::string($raw, 'code', "$path.code", true);
            $normalized = strtoupper(trim($code));
            if (isset($seenCodes[$normalized])) {
                throw new CatalogSchemaException("Дублирующийся код промокода: $code");
            }
            $seenCodes[$normalized] = true;

            $percent = self::int($raw, 'percent', "$path.percent", true);
            if ($percent < 1 || $percent > 100) {
                throw new CatalogSchemaException("$path.percent должен быть в диапазоне 1..100");
            }
            $from = self::date($raw, 'from', "$path.from");
            $to = self::date($raw, 'to', "$path.to");
            if ($from > $to) {
                throw new CatalogSchemaException("$path.from не может быть позже $path.to");
            }

            $minOrderRub = null;
            if (array_key_exists('minOrderRub', $raw) && $raw['minOrderRub'] !== null) {
                $minOrderRub = self::int($raw, 'minOrderRub', "$path.minOrderRub", true);
                if ($minOrderRub < 0) {
                    throw new CatalogSchemaException("$path.minOrderRub не может быть отрицательным");
                }
            }

            $result[] = new PromoCode($id, $code, $percent, $from, $to, $minOrderRub);
        }

        return $result;
    }

    /**
     * @return list<DeliveryMethod>
     */
    private static function buildDeliveryMethods(mixed $delivery): array
    {
        if (!is_array($delivery)) {
            throw new CatalogSchemaException('Секция delivery обязательна');
        }
        $methodsRaw = $delivery['methods'] ?? null;
        if (!is_array($methodsRaw) || $methodsRaw === []) {
            throw new CatalogSchemaException('delivery.methods должен быть непустым массивом');
        }

        $seen = [];
        $result = [];
        foreach ($methodsRaw as $i => $raw) {
            $path = "delivery.methods[$i]";
            $id = self::string($raw, 'id', "$path.id", true);
            if (isset($seen[$id])) {
                throw new CatalogSchemaException("Дублирующийся id способа доставки: $id");
            }
            $seen[$id] = true;

            $priceRub = self::int($raw, 'priceRub', "$path.priceRub", true);
            if ($priceRub < 0) {
                throw new CatalogSchemaException("$path.priceRub не может быть отрицательным");
            }

            $freeThresholdRub = null;
            if (array_key_exists('freeThresholdRub', $raw) && $raw['freeThresholdRub'] !== null) {
                $freeThresholdRub = self::int($raw, 'freeThresholdRub', "$path.freeThresholdRub", true);
                if ($freeThresholdRub <= 0) {
                    throw new CatalogSchemaException("$path.freeThresholdRub должен быть больше нуля");
                }
            }

            $result[] = new DeliveryMethod($id, self::string($raw, 'name', "$path.name", true), $priceRub, $freeThresholdRub);
        }

        return $result;
    }

    /**
     * @param array<string, true> $productIds
     */
    private static function buildGift(mixed $gift, array $productIds): GiftRule
    {
        if (!is_array($gift)) {
            throw new CatalogSchemaException('Секция gift обязательна');
        }
        $productId = self::string($gift, 'productId', 'gift.productId', true);
        if (!isset($productIds[$productId])) {
            throw new CatalogSchemaException("gift.productId ссылается на несуществующий товар $productId");
        }
        $thresholdRub = self::int($gift, 'thresholdRub', 'gift.thresholdRub', true);
        if ($thresholdRub < 0) {
            throw new CatalogSchemaException('gift.thresholdRub не может быть отрицательным');
        }

        return new GiftRule($productId, $thresholdRub);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<mixed>
     */
    private static function requireList(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value) || array_is_list($value) === false) {
            throw new CatalogSchemaException("Секция $key обязательна и должна быть массивом");
        }

        return $value;
    }

    private static function string(mixed $raw, int|string $key, string $path, bool $required): string
    {
        $value = is_array($raw) ? ($raw[$key] ?? null) : null;
        if ($value === null && !$required) {
            return '';
        }
        if (!is_string($value) || $value === '') {
            throw new CatalogSchemaException("$path обязателен и должен быть непустой строкой");
        }

        return $value;
    }

    private static function int(mixed $raw, string $key, string $path, bool $required): int
    {
        $value = is_array($raw) ? ($raw[$key] ?? null) : null;
        if ($value === null && !$required) {
            return 0;
        }
        if (!is_int($value)) {
            throw new CatalogSchemaException("$path обязателен и должен быть целым числом");
        }

        return $value;
    }

    private static function date(mixed $raw, string $key, string $path): string
    {
        $value = is_array($raw) ? ($raw[$key] ?? null) : null;
        if (!is_string($value) || $value === '') {
            throw new CatalogSchemaException("$path обязателен и должен быть датой в формате YYYY-MM-DD");
        }
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new CatalogSchemaException("$path имеет неверный формат даты (ожидается YYYY-MM-DD)");
        }

        return $value;
    }
}
