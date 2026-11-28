<?php

declare(strict_types=1);

namespace Src\Modules\Order\Application\UseCases;

use Src\Modules\Order\Application\Exceptions\OrderNotFoundException;
use Src\Modules\Order\Application\Ports\DomainEventPublisher;
use Src\Modules\Order\Domain\Repositories\OrderRepository;
use Src\Modules\Order\Domain\ValueObjects\OrderId\OrderId;

final class PlaceOrderUseCase
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly DomainEventPublisher $eventPublisher,
    ) {}

    public function execute(string $orderId): void
    {
        $orderId = OrderId::fromString($orderId);

        $order = $this->orderRepository->findById($orderId);

        if ($order === null) {
            throw OrderNotFoundException::withId($orderId);
        }

        $order->place();

        $this->orderRepository->save($order);

        $this->eventPublisher->publish($order->pullEvents());
    }
}
