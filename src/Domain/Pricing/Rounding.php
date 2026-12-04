<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * Целочисленное деление с округлением half-up (к ближайшему, при 0.5 — вверх).
 * Все суммы неотрицательны, поэтому реализация без учёта знака.
 */
final class Rounding
{
    public static function roundDiv(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new \InvalidArgumentException('Знаменатель должен быть положительным');
        }
        if ($numerator < 0) {
            throw new \InvalidArgumentException('Числитель не должен быть отрицательным');
        }

        $quotient = intdiv($numerator, $denominator);
        $remainder = $numerator - $quotient * $denominator;

        return 2 * $remainder >= $denominator ? $quotient + 1 : $quotient;
    }
}
