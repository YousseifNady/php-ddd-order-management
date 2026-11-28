<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Exceptions;

use InvalidArgumentException;
use Src\Modules\Order\Domain\ValueObjects\OrderLineId\OrderLineId;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;

final class InvalidOrderException extends InvalidArgumentException
{
    public static function currencyMismatch(Currency $expected, Currency $actual): self
    {
        return new self(
            "Cannot add order line with currency '{$actual->value}': order currency is '{$expected->value}'."
        );
    }

    public static function orderLineNotFound(OrderLineId $orderLineId): self
    {
        return new self("Order line '{$orderLineId->value()}' was not found in this order.");
    }
}
