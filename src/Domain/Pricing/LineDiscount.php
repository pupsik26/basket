<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

final class LineDiscount
{
    public function __construct(
        public readonly int $percent,
        public readonly int $amountRub,
    ) {
    }

    /**
     * @return array{percent: int, amountRub: int}
     */
    public function toArray(): array
    {
        return ['percent' => $this->percent, 'amountRub' => $this->amountRub];
    }
}
