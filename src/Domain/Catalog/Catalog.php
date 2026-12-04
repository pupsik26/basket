<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Exception\CatalogSchemaException;

/**
 * Агрегат каталога: хранит все сущности и строит индексы для быстрых lookup'ов.
 * Значения полей публичны только на чтение; индексы — приватные.
 */
final class Catalog
{
    /** @var array<string, Entity> */
    private array $entitiesById = [];
    /** @var array<string, Category> */
    private array $categoriesById = [];
    /** @var array<string, Product> */
    private array $productsById = [];
    /** @var array<string, DeliveryMethod> */
    private array $deliveryById = [];
    /** @var array<string, PromoCode> */
    private array $promoCodesByCode = [];
    /** @var array<string, list<CategoryPromo>> */
    private array $promosByCategory = [];

    /**
     * @param list<Entity>        $entities
     * @param list<Category>      $categories
     * @param list<Product>       $products
     * @param list<CategoryPromo> $categoryPromos
     * @param list<PromoCode>     $promoCodes
     * @param list<DeliveryMethod> $deliveryMethods
     */
    public function __construct(
        public readonly array $entities,
        public readonly array $categories,
        public readonly array $products,
        public readonly array $categoryPromos,
        public readonly array $promoCodes,
        public readonly array $deliveryMethods,
        public readonly GiftRule $gift,
    ) {
        foreach ($entities as $entity) {
            $this->entitiesById[$entity->id] = $entity;
        }
        foreach ($categories as $category) {
            $this->categoriesById[$category->id] = $category;
        }
        foreach ($products as $product) {
            $this->productsById[$product->id] = $product;
        }
        foreach ($deliveryMethods as $method) {
            $this->deliveryById[$method->id] = $method;
        }
        foreach ($promoCodes as $promoCode) {
            $this->promoCodesByCode[self::normalizeCode($promoCode->code)] = $promoCode;
        }
        foreach ($categoryPromos as $promo) {
            $this->promosByCategory[$promo->categoryId][] = $promo;
        }
    }

    public function product(string $id): ?Product
    {
        return $this->productsById[$id] ?? null;
    }

    public function category(string $id): ?Category
    {
        return $this->categoriesById[$id] ?? null;
    }

    public function entity(string $id): ?Entity
    {
        return $this->entitiesById[$id] ?? null;
    }

    public function deliveryMethod(string $id): ?DeliveryMethod
    {
        return $this->deliveryById[$id] ?? null;
    }

    public function promoCode(string $code): ?PromoCode
    {
        return $this->promoCodesByCode[self::normalizeCode($code)] ?? null;
    }

    /**
     * @return list<CategoryPromo>
     */
    public function promosForCategory(string $categoryId): array
    {
        return $this->promosByCategory[$categoryId] ?? [];
    }

    /**
     * Публичное представление каталога для фронта (без промокодов — они секретны).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'entities' => array_map(static fn (Entity $e): array => [
                'id' => $e->id,
                'name' => $e->name,
            ], $this->entities),
            'categories' => array_map(static fn (Category $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'parentId' => $c->parentId,
                'hidden' => $c->hidden,
            ], $this->categories),
            'products' => array_map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'priceRub' => $p->priceRub,
                'entityId' => $p->entityId,
                'categoryIds' => $p->categoryIds,
            ], $this->products),
            'categoryPromos' => array_map(static fn (CategoryPromo $p): array => [
                'id' => $p->id,
                'categoryId' => $p->categoryId,
                'percent' => $p->percent,
                'from' => $p->from,
                'to' => $p->to,
            ], $this->categoryPromos),
            'delivery' => [
                'methods' => array_map(static fn (DeliveryMethod $m): array => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'priceRub' => $m->priceRub,
                    'freeThresholdRub' => $m->freeThresholdRub,
                ], $this->deliveryMethods),
            ],
            'gift' => [
                'productId' => $this->gift->productId,
                'thresholdRub' => $this->gift->thresholdRub,
            ],
        ];
    }

    private static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }
}
