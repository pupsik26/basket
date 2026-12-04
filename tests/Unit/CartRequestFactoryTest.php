<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Cart\CartRequestFactory;
use App\Domain\Exception\CartException;
use PHPUnit\Framework\TestCase;

final class CartRequestFactoryTest extends TestCase
{
    public function testEmptyCart(): void
    {
        $this->expectErrorCode('EMPTY_CART', ['items' => []]);
    }

    public function testQuantityInvalid(): void
    {
        $this->expectErrorCode('QUANTITY_INVALID', ['items' => [['productId' => 'p1', 'quantity' => 0]]]);
        $this->expectErrorCode('QUANTITY_INVALID', ['items' => [['productId' => 'p1', 'quantity' => -1]]]);
        $this->expectErrorCode('QUANTITY_INVALID', ['items' => [['productId' => 'p1', 'quantity' => 1000]]]);
    }

    public function testQuantityAcceptsNumericString(): void
    {
        $request = CartRequestFactory::fromArray([
            'items' => [['productId' => 'p1', 'quantity' => '2']],
            'deliveryMethod' => 'standard',
        ]);

        $this->assertSame(2, $request->items[0]->quantity);
    }

    public function testDuplicatesAreMerged(): void
    {
        $request = CartRequestFactory::fromArray([
            'items' => [
                ['productId' => 'p1', 'quantity' => 2],
                ['productId' => 'p1', 'quantity' => 3],
            ],
            'deliveryMethod' => 'standard',
        ]);

        $this->assertSame(1, count($request->items));
        $this->assertSame(5, $request->items[0]->quantity);
    }

    public function testPromoCodeNormalized(): void
    {
        $request = CartRequestFactory::fromArray([
            'items' => [['productId' => 'p1', 'quantity' => 1]],
            'promoCode' => '  sport10 ',
            'deliveryMethod' => 'standard',
        ]);

        $this->assertSame('SPORT10', $request->promoCode);
    }

    public function testDeliveryMethodRequired(): void
    {
        $this->expectErrorCode('DELIVERY_METHOD_INVALID', ['items' => [['productId' => 'p1', 'quantity' => 1]]]);
    }

    public function testRegisteredDefaultsToFalse(): void
    {
        $request = CartRequestFactory::fromArray([
            'items' => [['productId' => 'p1', 'quantity' => 1]],
            'deliveryMethod' => 'standard',
        ]);

        $this->assertFalse($request->registered);
    }

    public function testRegisteredTrue(): void
    {
        $request = CartRequestFactory::fromArray([
            'items' => [['productId' => 'p1', 'quantity' => 1]],
            'customer' => ['registered' => true],
            'deliveryMethod' => 'standard',
        ]);

        $this->assertTrue($request->registered);
    }

    public function testItemMustBeArray(): void
    {
        $this->expectErrorCode('BAD_REQUEST', ['items' => ['nope']], 400);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function expectErrorCode(string $code, array $data, int $status = 422): void
    {
        try {
            CartRequestFactory::fromArray($data);
            $this->fail("Ожидалась CartException с кодом $code");
        } catch (CartException $exception) {
            $this->assertSame($code, $exception->errorCode);
            $this->assertSame($status, $exception->httpStatus);
        }
    }
}
