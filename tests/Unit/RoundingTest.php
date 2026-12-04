<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Pricing\Rounding;
use PHPUnit\Framework\TestCase;

final class RoundingTest extends TestCase
{
    public function testHalfUp(): void
    {
        $this->assertSame(3, Rounding::roundDiv(5, 2));
        $this->assertSame(1, Rounding::roundDiv(1, 2));
        $this->assertSame(0, Rounding::roundDiv(1, 4));
        $this->assertSame(2, Rounding::roundDiv(3, 2));
        $this->assertSame(2, Rounding::roundDiv(199, 100));
        $this->assertSame(2, Rounding::roundDiv(150, 100));
        $this->assertSame(1, Rounding::roundDiv(149, 100));
        $this->assertSame(0, Rounding::roundDiv(0, 100));
    }
}
