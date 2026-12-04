<?php

declare(strict_types=1);

namespace App\Domain\Time;

interface Clock
{
    public function now(): \DateTimeImmutable;
}
