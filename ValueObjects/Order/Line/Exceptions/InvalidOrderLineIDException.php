<?php

namespace ValueObjects\Order\Line\Exceptions;

use InvalidArgumentException;

final class InvalidOrderLineIDException extends InvalidArgumentException
{
    public static function invalidUUID(): self
    {
        return new self('Order ID must be a valid UUID');
    }
}
