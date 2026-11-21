<?php

declare(strict_types=1);

namespace Src\ValueObjects\Order\Line;

use Src\ValueObjects\Order\Line\Exceptions\InvalidOrderLineIDException;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final readonly class OrderLineID
{
    private readonly string $value;

    private function __construct(string $value)
    {
        $this->assertValueIsUUID($value);

        $this->value = strtolower($value);
    }

    public static function generate(): self
    {
        return new self(UuidV7::generate());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(OrderLineID $other): bool
    {
        return $this->value === $other->value;
    }

    public function value(): string
    {
        return $this->value;
    }

    private function assertValueIsUUID(string $value): void
    {
        if (!Uuid::isValid($value) || !Uuid::fromString($value) instanceof UuidV7) {
            throw InvalidOrderLineIDException::invalidUUID();
        }
    }
}
