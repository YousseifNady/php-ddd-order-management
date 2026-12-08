<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Src\Modules\Order\Application\UseCases\PlaceOrderUseCase;
use Src\Modules\Order\Domain\Entities\Order;
use Src\Modules\Order\Domain\Exceptions\InvalidOrderStateException;
use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Modules\Product\Domain\ValueObjects\Id\ProductId;
use Src\Modules\Order\Domain\ValueObjects\Quantity\Quantity;
use Src\Modules\Order\Infrastructure\Notifications\EmailOrderPlacedNotifier;
use Src\Modules\Order\Infrastructure\Repositories\InMemoryOrderRepository;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;
use Src\Shared\Domain\ValueObjects\Money\Money;


$orderId = OrderId::generate();
$currency = Currency::EGP;
$order = Order::create($orderId, $currency);

$productId = ProductId::generate();
$unitPrice = Money::of($currency, 10);
$quantity = Quantity::of(2);
$order->addLine(
    $productId,
    $quantity,
    $unitPrice
);

$inMemoryOrderRepository = new InMemoryOrderRepository();

$inMemoryOrderRepository->save($order);
$existsOrder = $inMemoryOrderRepository->findById($order->id());
echo 'Order status before placing: ' . $existsOrder->status()->value . PHP_EOL;

$emailNotifier = new EmailOrderPlacedNotifier();

$placeOrderUseCase = new PlaceOrderUseCase($inMemoryOrderRepository, $emailNotifier);

$placeOrderUseCase->execute($orderId->value());

echo 'Order status after placing:  ' . $existsOrder->status()->value . PHP_EOL;

try {
    $placeOrderUseCase->execute($orderId->value());
} catch (Exception $e) {
    if ($e instanceof InvalidOrderStateException) {
        echo $e->getMessage() . PHP_EOL;
        return;
    }

    echo 'Something Wrong. Please try again' . PHP_EOL;
}
