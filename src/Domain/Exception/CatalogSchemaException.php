<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Ошибка структуры каталога: невалидный JSON или нарушение схемы.
 * В отличие от CartException, это ошибка конфигурации, а не пользовательского ввода.
 */
final class CatalogSchemaException extends \RuntimeException
{
}
