<?php

declare(strict_types=1);

namespace Src\Shared\Domain\ValueObjects\Money\Exceptions;

use InvalidArgumentException;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;

final class InvalidMoneyException extends InvalidArgumentException
{
    public static function negativeAmount(int $amount): self
    {
        return new self(sprintf('Amount must not be negative, got %d', $amount));
    }

    public static function currencyMismatch(Currency $expected, Currency $actual): self
    {
        return new self(sprintf(
            'Currency mismatch: expected %s, got %s',
            $expected->value,
            $actual->value
        ));
    }

    public static function overflow(): self
    {
        return new self('Money amount exceeds the maximum supported value');
    }

    public static function negativeFactor(int $factor): self
    {
        return new self(sprintf('Factor must not be negative, got %d', $factor));
    }
}
