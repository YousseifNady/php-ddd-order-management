<?php

declare(strict_types=1);

namespace Entities\Order\Line;

use ValueObjects\Order\Line\OrderLineID;
use ValueObjects\Money\Money;
use Entities\Order\Line\Exceptions\InvalidOrderLineException;

final class OrderLine
{
    private const int MIN_QUANTITY = 1;
    private const int MAX_QUANTITY = 100;

    private readonly OrderLineID $id;
    private readonly string $productId;
    private int $quantity;
    private Money $unitPrice;

    private function __construct(OrderLineID $id, string $productId, int $quantity, Money $unitPrice)
    {
        $this->assertQuantityIsWithinRange($quantity);

        if ($unitPrice->isZero()) {
            throw InvalidOrderLineException::zeroUnitPrice();
        }

        $this->assertProductIdIsNotEmpty($productId);

        $this->id = $id;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public static function create(
        OrderLineID $id,
        string $productId,
        int $quantity,
        Money $unitPrice
    ): self {
        return new self($id, $productId, $quantity, $unitPrice);
    }

    public function equals(OrderLine $other)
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

    public function hasId(OrderLineID $id): bool
    {
        return $this->id->equals($id);
    }

    private function assertProductIdIsNotEmpty(string $productId): void
    {
        if (trim($productId) === '') {
            throw InvalidOrderLineException::emptyProductId();
        }
    }
}
