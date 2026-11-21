<?php

declare(strict_types=1);

namespace Src\Entities\Order\Entity\Enums;

enum OrderStatus: string
{
    case DRAFT = 'draft';
    case PLACED = 'placed';
    case SHIPPED = 'shipped';
    case CANCELLED = 'cancelled';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::PLACED, self::CANCELLED], true),
            self::PLACED => in_array($next, [self::SHIPPED, self::CANCELLED], true),
            default => false
        };
    }
}
