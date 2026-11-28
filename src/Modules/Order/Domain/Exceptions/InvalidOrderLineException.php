<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Exceptions;

use InvalidArgumentException;

final class InvalidOrderLineException extends InvalidArgumentException
{
    public static function lessThanMinQuantity(): self
    {
        return new self('Order line quantity must be greater than the minimum allowed value');
    }

    public static function greaterThanMaxQuantity(): self
    {
        return new self('Order line quantity must not exceed the maximum allowed value');
    }

    public static function zeroUnitPrice(): self
    {
        return new self('Order line unit price must not be zero');
    }

    public static function invalidQuantityChange(int $by): self
    {
        return new self("Quantity change must be between 1 and 100, got {$by}.");
    }

    public static function emptyProductId(): self
    {
        return new self('Product id must not be empty.');
    }
}
