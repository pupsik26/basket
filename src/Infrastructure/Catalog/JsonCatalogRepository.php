<?php

declare(strict_types=1);

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Catalog;
use App\Domain\Catalog\CatalogRepositoryInterface;
use App\Domain\Exception\CatalogSchemaException;

final class JsonCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(private readonly string $filePath)
    {
    }

    public function load(): Catalog
    {
        if (!is_file($this->filePath)) {
            throw new CatalogSchemaException("Файл каталога не найден: {$this->filePath}");
        }

        $contents = file_get_contents($this->filePath);
        if ($contents === false) {
            throw new CatalogSchemaException("Не удалось прочитать файл каталога: {$this->filePath}");
        }

        $data = json_decode($contents, true);
        if (!is_array($data)) {
            throw new CatalogSchemaException('Каталог должен быть корректным JSON-объектом');
        }

        return CatalogBuilder::build($data);
    }
}
