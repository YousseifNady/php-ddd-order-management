<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Src\Modules\Order\Application\UseCases\PlaceOrderUseCase;
use Src\Modules\Order\Domain\Entities\Order;
use Src\Modules\Order\Domain\Exceptions\InvalidOrderStateException;
use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Modules\Order\Infrastructure\Notifications\EmailOrderPlacedNotifier;
use Src\Modules\Order\Infrastructure\Repositories\InMemoryOrderRepository;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;


$orderId = OrderId::generate();
$currency = Currency::EGP;
$order = Order::create($orderId, $currency);

$inMemoryOrderRepository = new InMemoryOrderRepository();
$emailNotifier = new EmailOrderPlacedNotifier();
$placeOrderUseCase = new PlaceOrderUseCase($inMemoryOrderRepository, $emailNotifier);

$inMemoryOrderRepository->save($order);

try {
    $placeOrderUseCase->execute($orderId->value());
} catch (Exception $e) {
    if ($e instanceof InvalidOrderStateException) {
        echo $e->getMessage() . PHP_EOL;
        return;
    }

    echo 'Something Wrong. Please try again' . PHP_EOL;
    return;
}
