<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Time\Clock;

final class FixedClock implements Clock
{
    public function __construct(private readonly string $dateTime)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->dateTime, new \DateTimeZone('Europe/Moscow'));
    }
}
