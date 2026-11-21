<?php

declare(strict_types=1);

namespace Src\Entities\Order\Entity\Exceptions;

use Src\Entities\Order\Entity\Enums\OrderStatus;
use InvalidArgumentException;

class InvalidOrderException extends InvalidArgumentException
{
    public static function invalidTransition(OrderStatus $from, OrderStatus $to): self
    {
        return new self("Can not transition Order status from {$from->value} to {$to->value}");
    }

    public static function linesNotEditable(): self
    {
        return new self('Lines not editable');
    }

    public static function newLinesWithDifferentUnitPrice(): self
    {
        return new self('Adding order line which different unit price');
    }

    public static function linesWithMaxCount(): self
    {
        return new self('Order has the max count of lines');
    }

    public static function productAlreadyExists(): self
    {
        return new self('Product already exists');
    }

    public static function currenciesNotEqual(): self
    {
        return new self('You can not add new order line with different currency');
    }

    public static function orderLineNotFound(): self
    {
        return new self('Order line not found');
    }

    public static function cannotPlaceEmptyOrder(): self
    {
        return new self('Can not place an empty order');
    }
}
