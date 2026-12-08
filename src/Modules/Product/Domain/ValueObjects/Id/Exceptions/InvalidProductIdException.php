<?php

declare(strict_types=1);

namespace Src\Modules\Product\Domain\ValueObjects\Id\Exceptions;

use InvalidArgumentException;

final class InvalidProductIdException extends InvalidArgumentException
{
    public static function invalidUuidV7(): self
    {
        return new self('Product ID must be a valid UUIDv7.');
    }
}
