<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

interface CatalogRepositoryInterface
{
    public function load(): Catalog;
}
