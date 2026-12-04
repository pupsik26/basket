<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

final class Payment
{
    public function __construct(
        public readonly string $entityId,
        public readonly string $entityName,
        public readonly int $amountRub,
    ) {
    }

    /**
     * @return array{entityId: string, entityName: string, amountRub: int}
     */
    public function toArray(): array
    {
        return [
            'entityId' => $this->entityId,
            'entityName' => $this->entityName,
            'amountRub' => $this->amountRub,
        ];
    }
}
