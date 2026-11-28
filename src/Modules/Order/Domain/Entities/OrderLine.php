<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Entities;

use Src\Modules\Order\Domain\Exceptions\InvalidOrderLineException;
use Src\Modules\Order\Domain\ValueObjects\OrderLineId\OrderLineId;
use Src\Shared\Domain\ValueObjects\Money\Money;

final class OrderLine
{
    private const int MIN_QUANTITY = 1;
    private const int MAX_QUANTITY = 100;

    private readonly OrderLineId $id;
    private readonly string $productId;
    private int $quantity;
    private readonly Money $unitPrice;

    private function __construct(OrderLineId $id, string $productId, int $quantity, Money $unitPrice)
    {
        $this->assertQuantityIsWithinRange($quantity);

        if ($unitPrice->isZero()) {
            throw InvalidOrderLineException::zeroUnitPrice();
        }

        $normalizedProductId = trim($productId);
        $this->assertProductIdIsNotEmpty($normalizedProductId);

        $this->id = $id;
        $this->productId = $normalizedProductId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public static function create(
        OrderLineId $id,
        string $productId,
        int $quantity,
        Money $unitPrice
    ): self {
        return new self($id, $productId, $quantity, $unitPrice);
    }

    public function equals(OrderLine $other): bool
    {
        return $this->id->equals($other->id);
    }

    public function increaseQuantity(int $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity + $by;

        $this->assertQuantityIsWithinRange($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function decreaseQuantity(int $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity - $by;

        $this->assertQuantityIsWithinRange($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function total(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }

    public function hasId(OrderLineId $id): bool
    {
        return $this->id->equals($id);
    }

    public function hasProductId(string $productId): bool
    {
        return $this->productId === trim($productId);
    }

    public function id(): OrderLineId
    {
        return $this->id;
    }

    public function productId(): string
    {
        return $this->productId;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    private function assertQuantityIsWithinRange(int $quantity): void
    {
        if ($quantity < self::MIN_QUANTITY) {
            throw InvalidOrderLineException::lessThanMinQuantity();
        }

        if ($quantity > self::MAX_QUANTITY) {
            throw InvalidOrderLineException::greaterThanMaxQuantity();
        }
    }

    private function assertQuantityChangeIsValid(int $by): void
    {
        if ($by < self::MIN_QUANTITY || $by > self::MAX_QUANTITY) {
            throw InvalidOrderLineException::invalidQuantityChange($by);
        }
    }

    private function assertProductIdIsNotEmpty(string $productId): void
    {
        if ($productId === '') {
            throw InvalidOrderLineException::emptyProductId();
        }
    }
}
