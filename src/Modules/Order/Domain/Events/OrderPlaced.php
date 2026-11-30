<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Events;

use DateTimeImmutable;
use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Shared\Domain\ValueObjects\Money\Money;
use Src\Modules\Order\Domain\Dtos\OrderLineView;

final readonly class OrderPlaced
{
    public function __construct(
        public OrderId $orderId,
        public Money $total,
        public DateTimeImmutable $placedAt,

        /** @var list<OrderLineView> */
        public array $lines
    ) {}
}
