<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Modules\Order\Infrastructure\Repositories\InMemoryOrderRepository;

$orderIdNotSaved = OrderId::generate();

$inMemoryOrderRepository = new InMemoryOrderRepository();
$order = $inMemoryOrderRepository->findById($orderIdNotSaved);

if (! $order) {
    echo 'Order not found ' . PHP_EOL;
}
