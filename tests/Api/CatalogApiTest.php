<?php

declare(strict_types=1);

namespace App\Tests\Api;

final class CatalogApiTest extends ApiTestCase
{
    public function testCatalogDoesNotExposePromoCodes(): void
    {
        $response = $this->dispatch('GET', 'api/v1/catalog');

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->data;

        $this->assertArrayHasKey('products', $data);
        $this->assertArrayHasKey('categories', $data);
        $this->assertArrayHasKey('delivery', $data);
        $this->assertArrayHasKey('gift', $data);
        $this->assertArrayNotHasKey('promoCodes', $data);
    }

    public function testHealth(): void
    {
        $response = $this->dispatch('GET', 'api/v1/health');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', $response->data['status']);
    }
}
