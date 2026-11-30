<?php

declare(strict_types=1);

namespace Src\Modules\Order\Infrastructure\Notifications;

use Src\Modules\Order\Application\Ports\DomainEventPublisher;
use Src\Modules\Order\Domain\Events\OrderPlaced;

final class EmailOrderPlacedNotifier implements DomainEventPublisher
{
    /** @param list<object> $events */
    public function publish(array $events): void
    {
        foreach ($events as $event) {
            if ($event instanceof OrderPlaced) {
                $this->notify($event);
            }
        }
    }

    private function notify(OrderPlaced $event): void
    {
        echo sprintf(
            '[Email Stub] Order %s placed at %s (%d line(s)).',
            $event->orderId->value(),
            $event->placedAt->format('Y-m-d h:i A'),
            count($event->lines),
        ) . PHP_EOL;
    }
}
