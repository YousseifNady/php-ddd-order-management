<?php

declare(strict_types=1);

namespace Src\Entities\Order\Entity\Dtos;

use Src\ValueObjects\Money\Money;
use Src\ValueObjects\Order\Line\OrderLineID;

final class OrderLineView
{
    public function __construct(
        public readonly OrderLineID $orderLineId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly Money $unitPrice,
        public readonly Money $total,
    ) {}
}
