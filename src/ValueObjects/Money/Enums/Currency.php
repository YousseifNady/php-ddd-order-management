<?php

declare(strict_types=1);

namespace Src\ValueObjects\Money\Enums;

enum Currency: string
{
    case EGP = 'EGP';
    case USD = 'USD';
}
