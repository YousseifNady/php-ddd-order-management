<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\ValueObjects\OrderLineId\Exceptions;

use InvalidArgumentException;

final class InvalidOrderLineIdException extends InvalidArgumentException
{
    public static function invalidUuidV7(): self
    {
        return new self('Order line ID must be a valid UUIDv7.');
    }
}
