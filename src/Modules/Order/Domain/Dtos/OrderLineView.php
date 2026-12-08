<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Dtos;

use Src\Modules\Order\Domain\ValueObjects\LineId\OrderLineId;
use Src\Modules\Order\Domain\ValueObjects\Quantity\Quantity;
use Src\Modules\Product\Domain\ValueObjects\Id\ProductId;
use Src\Shared\Domain\ValueObjects\Money\Money;

final readonly class OrderLineView
{
    public function __construct(
        public OrderLineId $orderLineId,
        public ProductId $productId,
        public Quantity $quantity,
        public Money $unitPrice,
        public Money $total,
    ) {}
}
