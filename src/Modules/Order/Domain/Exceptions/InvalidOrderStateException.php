<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Exceptions;

use DomainException;
use Src\Modules\Order\Domain\Enums\OrderStatus;
use Src\Modules\Product\Domain\ValueObjects\Id\ProductId;

final class InvalidOrderStateException extends DomainException
{
    public static function linesNotEditable(OrderStatus $currentStatus): self
    {
        return new self(sprintf(
            "Cannot modify order lines while order status is '%s': order must be in '%s' status.",
            $currentStatus->value,
            OrderStatus::DRAFT->value
        ));
    }

    public static function maxLinesReached(int $maxLineCount): self
    {
        return new self(
            "Cannot add a new order line: order has reached the maximum limit of {$maxLineCount} lines."
        );
    }

    public static function invalidTransition(OrderStatus $from, OrderStatus $to): self
    {
        return new self("Cannot transition order status from '{$from->value}' to '{$to->value}'.");
    }

    public static function unitPriceMismatchForProduct(ProductId $productId): self
    {
        return new self(
            "Cannot add product '{$productId->value()}': an order line for this product already exists with a different unit price."
        );
    }

    public static function cannotPlaceEmptyOrder(): self
    {
        return new self('Cannot place an empty order: order must contain at least one line.');
    }
}
