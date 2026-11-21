<?php

declare(strict_types=1);

namespace Src\Entities\Order\Entity;

use Src\Entities\Order\Entity\Dtos\OrderLineView;
use Src\Entities\Order\Entity\Enums\OrderStatus;
use Src\Entities\Order\Entity\Exceptions\InvalidOrderException;
use Src\Entities\Order\Line\OrderLine;
use Src\ValueObjects\Money\Enums\Currency;
use Src\ValueObjects\Money\Money;
use Src\ValueObjects\Order\ID\OrderId;
use Src\ValueObjects\Order\Line\OrderLineID;

final class Order
{
    private const int MAX_LINE_COUNT = 20;

    private readonly OrderId $orderId;
    private readonly Currency $currency;
    private OrderStatus $status;
    /** @var array<OrderLine> */
    private array $lines;

    private function __construct(
        OrderId $orderId,
        Currency $currency,
        OrderStatus $status,
        array $lines
    ) {
        $this->orderId = $orderId;
        $this->currency = $currency;
        $this->status = $status;
        $this->lines = $lines;
    }

    public static function create(OrderId $orderId, Currency $currency): Order
    {
        return new self(
            $orderId,
            $currency,
            OrderStatus::DRAFT,
            []
        );
    }

    public function addLine(
        OrderLineID $orderLineId,
        string $productId,
        int $quantity,
        Money $unitPrice
    ): void {
        $this->assertLinesAreEditable();

        $this->assertCurrenciesAreEqual($unitPrice->currency());

        $existingLine = $this->findLineByProductId($productId);

        if ($this->isOrderLineExists($existingLine)) {
            $this->assertUnitPriceIsEqual($existingLine, $unitPrice);

            $existingLine->increaseQuantity($quantity);
            return;
        }

        $this->assertLinesLessThanAllowedMaxCount();

        $this->lines[] = OrderLine::create(
            $orderLineId,
            $productId,
            $quantity,
            $unitPrice
        );
    }

    public function removeLine(OrderLineID $orderLineId): void
    {
        $this->assertLinesAreEditable();

        foreach ($this->lines as $key => $line) {
            if ($line->hasId($orderLineId)) {
                unset($this->lines[$key]);
                $this->lines = array_values($this->lines);
                return;
            }
        }

        throw InvalidOrderException::orderLineNotFound();
    }

    public function place(): void
    {
        $this->assertCanTransitionTo(OrderStatus::PLACED);

        $this->assertHasLines();

        $this->status = OrderStatus::PLACED;
    }

    public function ship(): void
    {
        $this->assertCanTransitionTo(OrderStatus::SHIPPED);

        $this->status = OrderStatus::SHIPPED;
    }

    public function cancel(): void
    {
        $this->assertCanTransitionTo(OrderStatus::CANCELLED);

        $this->status = OrderStatus::CANCELLED;
    }

    public function equals(Order $other): bool
    {
        return $this->orderId->equals($other->orderId);
    }

    public function id(): OrderId
    {
        return $this->orderId;
    }

    public function orderStatus(): OrderStatus
    {
        return $this->status;
    }

    public function total(): Money
    {
        $total = Money::of(
            $this->currency,
            0
        );

        foreach ($this->lines as $currentLine) {
            $total = $currentLine->total()->add($total);
        }

        return $total;
    }

    public function increaseLineQuantity(OrderLineID $orderLineId, int $by): void
    {
        $this->assertLinesAreEditable();

        $this->getLine($orderLineId)->increaseQuantity($by);
    }

    public function decreaseLineQuantity(OrderLineID $orderLineId, int $by): void
    {
        $this->assertLinesAreEditable();

        $this->getLine($orderLineId)->decreaseQuantity($by);
    }

    private function getLine(OrderLineID $orderLineId): OrderLine
    {
        $line = $this->findLine($orderLineId);

        if ($line === null) {
            throw InvalidOrderException::orderLineNotFound();
        }

        return $line;
    }

    public function lines(): array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            array_push(
                $lines,
                new OrderLineView(
                    $line->id(),
                    $line->productId(),
                    $line->quantity(),
                    $line->unitPrice(),
                    $line->total()
                )
            );
        }

        return $lines;
    }

    private function assertLinesAreEditable(): void
    {
        if ($this->status !== OrderStatus::DRAFT) {
            throw InvalidOrderException::linesNotEditable();
        }
    }

    private function assertCanTransitionTo(OrderStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw InvalidOrderException::invalidTransition($this->status, $next);
        }
    }

    private function assertCurrenciesAreEqual(Currency $currency): void
    {
        if ($this->currency !== $currency) {
            throw InvalidOrderException::currenciesNotEqual();
        }
    }

    private function findLine(OrderLineID $orderLineId): ?OrderLine
    {
        foreach ($this->lines as $line) {
            if ($line->hasId($orderLineId)) {
                return $line;
            }
        }

        return null;
    }

    private function isOrderLineExists(?OrderLine $exists): bool
    {
        return $exists !== null;
    }

    private function assertUnitPriceIsEqual(OrderLine $exists, Money $unitPrice): void
    {
        $isEqual = $exists->unitPrice()->equals($unitPrice);

        if (!$isEqual) {
            throw InvalidOrderException::newLinesWithDifferentUnitPrice();
        }
    }

    private function assertLinesLessThanAllowedMaxCount(): void
    {
        if (count($this->lines) >= self::MAX_LINE_COUNT) {
            throw InvalidOrderException::linesWithMaxCount();
        }
    }

    private function assertHasLines(): void
    {
        if (empty($this->lines)) {
            throw InvalidOrderException::cannotPlaceEmptyOrder();
        }
    }

    private function findLineByProductId(string $productId): ?OrderLine
    {
        foreach ($this->lines as $line) {
            if ($line->hasProductId($productId)) {
                return $line;
            }
        }

        return null;
    }
}
