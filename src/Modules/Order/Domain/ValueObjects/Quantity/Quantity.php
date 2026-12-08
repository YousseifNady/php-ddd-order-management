<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\ValueObjects\Quantity;

use Src\Modules\Order\Domain\ValueObjects\Quantity\Exceptions\InvalidQuantityStateException;

final readonly class Quantity
{
    private int $value;

    private function __construct(int $value)
    {
        $this->assertValueNotNegative($value);
        $this->assertValueIsApplicable($value);

        $this->value = $value;
    }

    public static function of(int $value): Quantity
    {
        return new self($value);
    }

    public function add(Quantity $other): Quantity
    {
        if ($other->value() > PHP_INT_MAX - $this->value) {
            throw InvalidQuantityStateException::quantityNotApplicable();
        }

        $newvalue = $this->value + $other->value();

        return new self($newvalue);
    }

    public function subtract(Quantity $other): Quantity
    {
        if ($other->value() > $this->value) {
            throw InvalidQuantityStateException::quantityIsNegative();
        }

        $newvalue = $this->value - $other->value();

        return new self($newvalue);
    }

    public function equals(Quantity $other): bool
    {
        return $other->value() === $this->value;
    }

    public function value(): int
    {
        return $this->value;
    }

    private function assertValueIsApplicable(int $value): void
    {
        if ($value >= PHP_INT_MAX) {
            throw InvalidQuantityStateException::quantityNotApplicable();
        }
    }

    private function assertValueNotNegative(int $value): void
    {
        if ($value < 0) {
            throw InvalidQuantityStateException::quantityIsNegative();
        }
    }
}
