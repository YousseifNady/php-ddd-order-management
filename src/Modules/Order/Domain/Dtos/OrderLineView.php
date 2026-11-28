<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Dtos;

use Src\Modules\Order\Domain\ValueObjects\OrderLineId\OrderLineId;
use Src\Shared\Domain\ValueObjects\Money\Money;

final readonly class OrderLineView
{
    public function __construct(
        public OrderLineId $orderLineId,
        public string $productId,
        public int $quantity,
        public Money $unitPrice,
        public Money $total,
    ) {}
}
