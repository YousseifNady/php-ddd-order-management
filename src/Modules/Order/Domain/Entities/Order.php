<?php

declare(strict_types=1);

namespace Src\Modules\Order\Domain\Entities;

use DateTimeImmutable;
use Src\Modules\Order\Domain\Dtos\OrderLineView;
use Src\Modules\Order\Domain\Enums\OrderStatus;
use Src\Modules\Order\Domain\Events\OrderPlaced;
use Src\Modules\Order\Domain\Exceptions\InvalidOrderException;
use Src\Modules\Order\Domain\Exceptions\InvalidOrderStateException;
use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Modules\Product\Domain\ValueObjects\Id\ProductId;
use Src\Modules\Order\Domain\ValueObjects\LineId\OrderLineId;
use Src\Modules\Order\Domain\ValueObjects\Quantity\Quantity;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;
use Src\Shared\Domain\ValueObjects\Money\Money;

final class Order
{
    private const int MAX_LINE_COUNT = 20;

    private readonly OrderId $id;
    private readonly Currency $currency;
    private OrderStatus $status;
    /** @var list<OrderLine> */
    private array $lines;
    private ?DateTimeImmutable $placedAt = null;
    /** @var list<object> */
    private array $events = [];

    /** @param list<OrderLine> $lines */
    private function __construct(
        OrderId $id,
        Currency $currency,
        OrderStatus $status,
        array $lines
    ) {
        $this->id = $id;
        $this->currency = $currency;
        $this->status = $status;
        $this->lines = $lines;
    }

    public static function create(OrderId $id, Currency $currency): Order
    {
        return new self(
            $id,
            $currency,
            OrderStatus::DRAFT,
            []
        );
    }

    public function addLine(
        ProductId $productId,
        Quantity $quantity,
        Money $unitPrice
    ): void {
        $this->assertLinesAreEditable();

        $this->assertSameCurrency($unitPrice->currency());
        $this->assertQuantityNotEqualZero($quantity);

        $existingLine = $this->findLineByProductId($productId);

        if ($existingLine !== null) {
            $this->assertSameUnitPrice($existingLine, $unitPrice);

            $existingLine->increaseQuantity($quantity);
            return;
        }

        $this->assertMaxLinesNotReached();

        $this->lines[] = OrderLine::create(
            OrderLineId::generate(),
            $productId,
            $quantity,
            $unitPrice
        );
    }

    public function removeLine(OrderLineId $orderLineId): void
    {
        $this->assertLinesAreEditable();

        foreach ($this->lines as $key => $line) {
            if ($line->hasId($orderLineId)) {
                unset($this->lines[$key]);
                $this->lines = array_values($this->lines);
                return;
            }
        }

        throw InvalidOrderException::orderLineNotFound($orderLineId);
    }

    public function place(): void
    {
        $this->assertCanTransitionTo(OrderStatus::PLACED);

        $this->assertHasLines();

        $this->status = OrderStatus::PLACED;
        $this->placedAt = new DateTimeImmutable();

        $this->events[] = new OrderPlaced(
            $this->id,
            $this->total(),
            $this->placedAt,
            $this->lines()
        );
    }

    /** @return list<object> */
    public function pullEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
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
        return $this->id->equals($other->id);
    }

    public function id(): OrderId
    {
        return $this->id;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function total(): Money
    {
        $total = Money::of($this->currency, 0);

        foreach ($this->lines as $currentLine) {
            $total = $currentLine->total()->add($total);
        }

        return $total;
    }

    public function increaseLineQuantity(OrderLineId $orderLineId, Quantity $by): void
    {
        $this->assertLinesAreEditable();
        $this->assertQuantityNotEqualZero($by);

        $this->getLineById($orderLineId)->increaseQuantity($by);
    }

    public function decreaseLineQuantity(OrderLineId $orderLineId, Quantity $by): void
    {
        $this->assertLinesAreEditable();
        $this->assertQuantityNotEqualZero($by);

        $orderLine = $this->getLineById($orderLineId);
        $orderLine->decreaseQuantity($by);

        if ($orderLine->quantity()->value() === 0) {
            $this->removeLine($orderLineId);
        }
    }

    /** @return list<OrderLineView> */
    public function lines(): array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            $lines[] = new OrderLineView(
                $line->id(),
                $line->productId(),
                $line->quantity(),
                $line->unitPrice(),
                $line->total()
            );
        }

        return $lines;
    }

    private function getLineById(OrderLineId $orderLineId): OrderLine
    {
        $line = $this->findLineById($orderLineId);

        if ($line === null) {
            throw InvalidOrderException::orderLineNotFound($orderLineId);
        }

        return $line;
    }

    private function assertLinesAreEditable(): void
    {
        if ($this->status !== OrderStatus::DRAFT) {
            throw InvalidOrderStateException::linesNotEditable($this->status);
        }
    }

    private function assertCanTransitionTo(OrderStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw InvalidOrderStateException::invalidTransition($this->status, $next);
        }
    }

    private function assertSameCurrency(Currency $currency): void
    {
        if ($this->currency !== $currency) {
            throw InvalidOrderException::currencyMismatch($this->currency, $currency);
        }
    }

    private function findLineById(OrderLineId $orderLineId): ?OrderLine
    {
        foreach ($this->lines as $line) {
            if ($line->hasId($orderLineId)) {
                return $line;
            }
        }

        return null;
    }

    private function assertSameUnitPrice(OrderLine $existingLine, Money $unitPrice): void
    {
        if (!$existingLine->unitPrice()->equals($unitPrice)) {
            throw InvalidOrderStateException::unitPriceMismatchForProduct($existingLine->productId());
        }
    }

    private function assertQuantityNotEqualZero(Quantity $quantity)
    {
        if ($quantity->value() === 0) {
            throw InvalidOrderException::quantityEqualZero($quantity);
        }
    }

    private function assertMaxLinesNotReached(): void
    {
        if (count($this->lines) >= self::MAX_LINE_COUNT) {
            throw InvalidOrderStateException::maxLinesReached(self::MAX_LINE_COUNT);
        }
    }

    private function assertHasLines(): void
    {
        if ($this->lines === []) {
            throw InvalidOrderStateException::cannotPlaceEmptyOrder();
        }
    }

    private function findLineByProductId(ProductId $productId): ?OrderLine
    {
        foreach ($this->lines as $line) {
            if ($line->hasProductId($productId)) {
                return $line;
            }
        }

        return null;
    }
}
