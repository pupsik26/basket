<?php

declare(strict_types=1);

namespace App\Domain\Time;

final class SystemClock implements Clock
{
    public const TIMEZONE = 'Europe/Moscow';

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE));
    }
}
