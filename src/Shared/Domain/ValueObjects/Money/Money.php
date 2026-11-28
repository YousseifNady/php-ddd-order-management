<?php

declare(strict_types=1);

namespace Src\Shared\Domain\ValueObjects\Money;

use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;
use Src\Shared\Domain\ValueObjects\Money\Exceptions\InvalidMoneyException;

final readonly class Money
{
    private Currency $currency;
    private int $amount;

    private function __construct(Currency $currency, int $amount)
    {
        $this->assertNonNegative($amount);

        $this->currency = $currency;
        $this->amount = $amount;
    }

    public static function of(Currency $currency, int $amount): Money
    {
        return new self($currency, $amount);
    }

    public function add(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw InvalidMoneyException::currencyMismatch($this->currency, $other->currency);
        }

        if ($other->amount > PHP_INT_MAX - $this->amount) {
            throw InvalidMoneyException::overflow();
        }

        return new self($this->currency, $this->amount + $other->amount);
    }

    public function multiply(int $factor): Money
    {
        if ($factor < 0) {
            throw InvalidMoneyException::negativeFactor($factor);
        }

        if ($factor === 0) {
            return new self($this->currency, 0);
        }

        if ($this->amount > intdiv(PHP_INT_MAX, $factor)) {
            throw InvalidMoneyException::overflow();
        }

        return new self($this->currency, $this->amount * $factor);
    }

    public function equals(Money $other): bool
    {
        return $this->currency === $other->currency &&
            $this->amount === $other->amount;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    private function assertNonNegative(int $amount): void
    {
        if ($amount < 0) {
            throw InvalidMoneyException::negativeAmount($amount);
        }
    }
}
