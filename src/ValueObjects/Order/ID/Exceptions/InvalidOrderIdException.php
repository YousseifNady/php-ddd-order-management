<?php

declare(strict_types=1);

namespace Src\ValueObjects\Order\ID\Exceptions;

use InvalidArgumentException;

final class InvalidOrderIdException extends InvalidArgumentException
{
    public static function invalidUUID(): self
    {
        return new self('Order ID must be a valid UUID');
    }
}
