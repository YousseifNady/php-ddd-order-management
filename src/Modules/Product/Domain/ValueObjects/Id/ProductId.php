<?php

declare(strict_types=1);

namespace Src\Modules\Product\Domain\ValueObjects\Id;

use Src\Modules\Product\Domain\ValueObjects\Id\Exceptions\InvalidProductIdException;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final readonly class ProductId
{
    private string $value;

    private function __construct(string $value)
    {
        $this->assertValueIsUuidV7($value);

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

    public function equals(ProductId $other): bool
    {
        return $this->value === $other->value;
    }

    public function value(): string
    {
        return $this->value;
    }

    private function assertValueIsUuidV7(string $value): void
    {
        if (!Uuid::isValid($value) || !Uuid::fromString($value) instanceof UuidV7) {
            throw InvalidProductIdException::invalidUuidV7();
        }
    }
}
