<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Pricing\PaymentSplitter;
use App\Tests\Support\CatalogFactory;
use PHPUnit\Framework\TestCase;

final class PaymentSplitterTest extends TestCase
{
    public function testProportionalSplit(): void
    {
        $catalog = CatalogFactory::build();
        $payments = PaymentSplitter::split(['e1' => 1000, 'e2' => 2000], 300, $catalog);

        $this->assertSame(2, count($payments));
        $this->assertSame('e1', $payments[0]->entityId);
        $this->assertSame(1100, $payments[0]->amountRub);
        $this->assertSame(2200, $payments[1]->amountRub);
    }

    public function testLargestRemainder(): void
    {
        $catalog = CatalogFactory::build();
        $payments = PaymentSplitter::split(['e1' => 1, 'e2' => 2], 100, $catalog);

        $sum = array_sum(array_map(static fn ($p) => $p->amountRub, $payments));
        // Итог = товары (3) + доставка (100).
        $this->assertSame(103, $sum);

        $byId = [];
        foreach ($payments as $payment) {
            $byId[$payment->entityId] = $payment->amountRub;
        }
        // Доля доставки: e1 = 33, e2 = 67 (остаток у e2 по наибольшему остатку).
        $this->assertSame(34, $byId['e1']);
        $this->assertSame(69, $byId['e2']);
    }

    public function testRemainderTieBrokenByEntityId(): void
    {
        $catalog = CatalogFactory::build([
            'entities' => [
                ['id' => 'e1', 'name' => 'A'],
                ['id' => 'e2', 'name' => 'B'],
                ['id' => 'e3', 'name' => 'C'],
            ],
        ]);
        $payments = PaymentSplitter::split(['e1' => 1, 'e2' => 1, 'e3' => 1], 100, $catalog);

        $sum = array_sum(array_map(static fn ($p) => $p->amountRub, $payments));
        $this->assertSame(103, $sum);

        $byId = [];
        foreach ($payments as $payment) {
            $byId[$payment->entityId] = $payment->amountRub;
        }
        // При равных остатках лишний рубль достаётся сущности с меньшим id (e1).
        $this->assertSame(35, $byId['e1']);
        $this->assertSame(34, $byId['e2']);
        $this->assertSame(34, $byId['e3']);
    }

    public function testZeroDelivery(): void
    {
        $catalog = CatalogFactory::build();
        $payments = PaymentSplitter::split(['e1' => 1000, 'e2' => 2000], 0, $catalog);

        $this->assertSame(1000, $payments[0]->amountRub);
        $this->assertSame(2000, $payments[1]->amountRub);
    }

    public function testSingleEntityTakesWholeDelivery(): void
    {
        $catalog = CatalogFactory::build();
        $payments = PaymentSplitter::split(['e1' => 2500], 300, $catalog);

        $this->assertSame(1, count($payments));
        $this->assertSame(2800, $payments[0]->amountRub);
    }
}
