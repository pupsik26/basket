<?php

declare(strict_types=1);

namespace App\Domain\Cart;

use App\Domain\Exception\CartException;

/**
 * Собирает и валидирует CartRequest из массива (тело JSON-запроса).
 * Структурные проверки — здесь; проверки, требующие каталога (существование товара,
 * способа доставки), — в PricingService.
 */
final class CartRequestFactory
{
    public const MAX_QUANTITY = 999;

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): CartRequest
    {
        $itemsRaw = $data['items'] ?? null;
        if (!is_array($itemsRaw) || $itemsRaw === []) {
            throw new CartException('EMPTY_CART', 'Корзина пуста', 422);
        }

        /** @var array<string, int> $merged */
        $merged = [];
        foreach ($itemsRaw as $i => $item) {
            if (!is_array($item)) {
                throw new CartException('BAD_REQUEST', "items[$i] должен быть объектом", 400);
            }

            $productId = $item['productId'] ?? null;
            if (is_int($productId)) {
                $productId = (string) $productId;
            }
            if (!is_string($productId) || $productId === '') {
                throw new CartException('BAD_REQUEST', "items[$i].productId обязателен", 400);
            }

            $quantity = $item['quantity'] ?? null;
            if (is_string($quantity) && ctype_digit($quantity)) {
                $quantity = (int) $quantity;
            }
            if (!is_int($quantity) || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
                throw new CartException(
                    'QUANTITY_INVALID',
                    "Некорректное количество товара {$productId} (допустимо 1.." . self::MAX_QUANTITY . ')',
                    422,
                );
            }

            $merged[$productId] = ($merged[$productId] ?? 0) + $quantity;
        }

        $items = [];
        foreach ($merged as $productId => $quantity) {
            if ($quantity > self::MAX_QUANTITY) {
                throw new CartException(
                    'QUANTITY_INVALID',
                    "Суммарное количество товара {$productId} превышает " . self::MAX_QUANTITY,
                    422,
                );
            }
            $items[] = new CartItem($productId, $quantity);
        }

        $customer = $data['customer'] ?? null;
        if ($customer !== null && !is_array($customer)) {
            throw new CartException('BAD_REQUEST', 'customer должен быть объектом', 400);
        }
        $registered = (bool) ($customer['registered'] ?? false);

        $promoCode = $data['promoCode'] ?? null;
        if ($promoCode !== null) {
            if (!is_string($promoCode) || trim($promoCode) === '') {
                throw new CartException('BAD_REQUEST', 'promoCode должен быть непустой строкой', 400);
            }
            $promoCode = strtoupper(trim($promoCode));
        }

        $deliveryMethod = $data['deliveryMethod'] ?? null;
        if (!is_string($deliveryMethod) || $deliveryMethod === '') {
            throw new CartException('DELIVERY_METHOD_INVALID', 'Не указан способ доставки', 422);
        }

        return new CartRequest($items, $registered, $promoCode, $deliveryMethod);
    }
}
