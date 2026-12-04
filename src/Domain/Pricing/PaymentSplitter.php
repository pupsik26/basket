<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Domain\Catalog\Catalog;

/**
 * Делит заказ на платежи по юрлицам. Товары относятся к юрлицу товара целиком;
 * стоимость доставки делится пропорционально стоимости товаров юрлица методом
 * наибольших остатков, чтобы сумма платежей всегда была равна итогу.
 */
final class PaymentSplitter
{
    /**
     * @param array<string, int> $entityTotals entityId => сумма товаров юрлица, руб.
     *
     * @return list<Payment>
     */
    public static function split(array $entityTotals, int $deliveryRub, Catalog $catalog): array
    {
        $entityIds = array_keys($entityTotals);
        sort($entityIds);

        if ($entityIds === []) {
            return [];
        }

        $goodsTotal = array_sum($entityTotals);

        $baseShare = [];
        $remainders = [];
        $leftover = $deliveryRub;
        foreach ($entityIds as $entityId) {
            $amount = $entityTotals[$entityId];
            if ($deliveryRub > 0 && $goodsTotal > 0) {
                $share = intdiv($amount * $deliveryRub, $goodsTotal);
                $remainders[$entityId] = $amount * $deliveryRub - $share * $goodsTotal;
            } else {
                $share = 0;
                $remainders[$entityId] = 0;
            }
            $baseShare[$entityId] = $share;
            $leftover -= $share;
        }

        // Раздаём оставшиеся рубли сущностям с наибольшим остатком.
        $order = $entityIds;
        usort($order, static function (string $a, string $b) use ($remainders, $entityTotals): int {
            if ($remainders[$b] !== $remainders[$a]) {
                return $remainders[$b] <=> $remainders[$a];
            }
            if ($entityTotals[$b] !== $entityTotals[$a]) {
                return $entityTotals[$b] <=> $entityTotals[$a];
            }

            return strcmp($a, $b);
        });

        for ($i = 0; $i < $leftover; $i++) {
            $baseShare[$order[$i]] += 1;
        }

        $payments = [];
        foreach ($entityIds as $entityId) {
            $entity = $catalog->entity($entityId);
            $payments[] = new Payment(
                $entityId,
                $entity?->name ?? $entityId,
                $entityTotals[$entityId] + $baseShare[$entityId],
            );
        }

        return $payments;
    }
}
