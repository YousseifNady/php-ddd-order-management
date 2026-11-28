<?php

declare(strict_types=1);

namespace Src\Modules\Order\Application\Ports;

interface DomainEventPublisher
{
    /** @param list<object> $events */
    public function publish(array $events): void;
}
