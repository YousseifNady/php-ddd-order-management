<?php

declare(strict_types=1);

namespace Src\ValueObjects\Order\Line\Exceptions;

use InvalidArgumentException;

final class InvalidOrderLineIDException extends InvalidArgumentException
{
    public static function invalidUUID(): self
    {
        return new self('Order Line ID must be a valid UUID');
    }
}
