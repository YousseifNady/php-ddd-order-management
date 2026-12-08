<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\ValueObjects\Quantity\Exceptions;

use DomainException;

final class InvalidQuantityStateException extends DomainException
{
    public static function quantityNotApplicable(): self
    {
        return new self('Quantity not applicable');
    }

    public static function quantityIsNegative(): self
    {
        return new self('Quantity must not be negative');
    }
}
