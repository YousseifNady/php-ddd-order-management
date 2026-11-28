<?php

declare(strict_types=1);

namespace Src\Modules\Order\Application\Exceptions;

use RuntimeException;
use Src\Modules\Order\Domain\ValueObjects\OrderId\OrderId;

final class OrderNotFoundException extends RuntimeException
{
    public static function withId(OrderId $orderId): self
    {
        return new self("Order '{$orderId->value()}' was not found.");
    }
}
