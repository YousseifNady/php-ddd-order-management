<?php

declare(strict_types=1);

namespace Src\Modules\Order\Infrastructure\Repositories;

use Src\Modules\Order\Domain\Entities\Order;
use Src\Modules\Order\Domain\Repositories\OrderRepository;
use Src\Modules\Order\Domain\ValueObjects\OrderId\OrderId;

final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<string, Order> */
    private array $orders = [];

    public function findById(OrderId $orderId): ?Order
    {
        $orderIdKey = $orderId->value();

        return $this->orders[$orderIdKey] ?? null;
    }

    public function save(Order $order): void
    {
        $orderIdKey = $order->id()->value();

        $this->orders[$orderIdKey] = $order;
    }
}
