<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Entities;

use Src\Modules\Order\Domain\Exceptions\InvalidOrderLineException;
use Src\Modules\Product\Domain\ValueObjects\Id\ProductId;
use Src\Modules\Order\Domain\ValueObjects\LineId\OrderLineId;
use Src\Modules\Order\Domain\ValueObjects\Quantity\Quantity;
use Src\Shared\Domain\ValueObjects\Money\Money;

final class OrderLine
{
    /**
     * Zero is allowed only as the result of a decrease; Order removes the line then.
     * Order rejects zero for any requested quantity (add / increase / decrease).
     */
    private const int MIN_QUANTITY = 0;
    private const int MAX_QUANTITY = 100;

    private readonly OrderLineId $id;
    private readonly ProductId $productId;
    private Quantity $quantity;
    private readonly Money $unitPrice;

    private function __construct(OrderLineId $id, ProductId $productId, Quantity $quantity, Money $unitPrice)
    {
        $this->assertQuantityIsWithinRange($quantity);

        if ($unitPrice->isZero()) {
            throw InvalidOrderLineException::zeroUnitPrice();
        }

        $this->id = $id;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public static function create(
        OrderLineId $id,
        ProductId $productId,
        Quantity $quantity,
        Money $unitPrice
    ): self {
        return new self($id, $productId, $quantity, $unitPrice);
    }

    public function equals(OrderLine $other): bool
    {
        return $this->id->equals($other->id);
    }

    public function increaseQuantity(Quantity $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity->add($by);

        $this->assertQuantityIsWithinRange($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function decreaseQuantity(Quantity $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity->subtract($by);

        $this->assertQuantityIsWithinRange($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function total(): Money
    {
        return $this->unitPrice->multiply($this->quantity->value());
    }

    public function hasId(OrderLineId $id): bool
    {
        return $this->id->equals($id);
    }

    public function hasProductId(ProductId $productId): bool
    {
        return $this->productId->equals($productId);
    }

    public function id(): OrderLineId
    {
        return $this->id;
    }

    public function productId(): ProductId
    {
        return $this->productId;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    private function assertQuantityIsWithinRange(Quantity $quantity): void
    {
        if ($quantity->value() < self::MIN_QUANTITY) {
            throw InvalidOrderLineException::lessThanMinQuantity();
        }

        if ($quantity->value() > self::MAX_QUANTITY) {
            throw InvalidOrderLineException::greaterThanMaxQuantity();
        }
    }

    private function assertQuantityChangeIsValid(Quantity $by): void
    {
        if ($by->value() < self::MIN_QUANTITY || $by->value() > self::MAX_QUANTITY) {
            throw InvalidOrderLineException::invalidQuantityChange($by);
        }
    }
}
