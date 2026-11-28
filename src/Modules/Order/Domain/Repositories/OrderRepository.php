<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Repositories;

use Src\Modules\Order\Domain\Entities\Order;
use Src\Modules\Order\Domain\ValueObjects\OrderId\OrderId;

interface OrderRepository
{
    public function findById(OrderId $orderId): ?Order;

    public function save(Order $order): void;
}
