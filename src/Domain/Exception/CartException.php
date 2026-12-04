<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Бизнес-ошибка расчёта корзины. Код используется как machine-readable признак
 * в теле ответа API, httpStatus — как HTTP-статус.
 */
final class CartException extends \RuntimeException
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 422,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
