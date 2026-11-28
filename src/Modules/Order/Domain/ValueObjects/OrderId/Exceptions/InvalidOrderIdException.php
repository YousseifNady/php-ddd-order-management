<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\ValueObjects\OrderId\Exceptions;

use InvalidArgumentException;

final class InvalidOrderIdException extends InvalidArgumentException
{
    public static function invalidUuidV7(): self
    {
        return new self('Order ID must be a valid UUIDv7.');
    }
}
