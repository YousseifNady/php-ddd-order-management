# 🏗️ DDD Order Management — PHP

A tactical **Domain-Driven Design (DDD)** learning exercise in PHP 8.4, modeling an **Order Management** bounded context using Aggregate Roots, Entities, Value Objects, Domain Events, Repositories, Ports, and Use Cases — with zero framework coupling.

---

## ✨ Highlights

| Principle | How it's applied |
|---|---|
| **Rich Domain Model** | Business rules and invariants live inside `Order` and `OrderLine` — no anemic models |
| **Value Objects** | `OrderId`, `OrderLineId`, and `Money` are `final readonly`, immutable, self-validating types |
| **Domain Events** | `OrderPlaced` captures a snapshot when an order transitions to *Placed* and is pulled via `pullEvents()` |
| **Ports & Adapters** | `PlaceOrderUseCase` depends on abstractions (`OrderRepository`, `DomainEventPublisher`), decoupled from infrastructure |
| **Modular Structure** | Organized by bounded context under `src/Modules/` and `src/Shared/` |
| **Strict Typing** | Targets **PHP 8.4** with `declare(strict_types=1)` across all PHP files, `readonly` classes, backed enums, and typed constants |

---

## 📂 Project Structure

```text
.
├── .vscode/
│   └── settings.json                   # Optional VS Code settings (disables autocomplete for manual practice)
├── bin/
│   ├── place-empty-order.php           # Guard check: rejects placing an order with no lines
│   ├── place-order-not-found.php       # Lookup scenario: querying a non-existent order ID
│   ├── place-order-twice.php           # Guard check: rejects placing an already placed order
│   └── place-order.php                 # Happy path CLI demo executing the PlaceOrder flow
├── docs/                               # Exercise notes & design summaries
└── src/
    ├── Modules/
    │   └── Order/
    │       ├── Application/
    │       │   ├── Exceptions/         # OrderNotFoundException
    │       │   ├── Ports/              # DomainEventPublisher interface
    │       │   └── UseCases/           # PlaceOrderUseCase
    │       ├── Domain/
    │       │   ├── Dtos/               # OrderLineView (immutable read projection)
    │       │   ├── Entities/           # Order (Aggregate Root), OrderLine (child entity)
    │       │   ├── Enums/              # OrderStatus (draft → placed → shipped / cancelled)
    │       │   ├── Events/             # OrderPlaced domain event
    │       │   ├── Exceptions/         # InvalidOrderException, InvalidOrderLineException, InvalidOrderStateException
    │       │   ├── Repositories/       # OrderRepository interface
    │       │   └── ValueObjects/
    │       │       ├── Id/             # OrderId (UUIDv7) + InvalidOrderIdException
    │       │       └── LineId/         # OrderLineId (UUIDv7) + InvalidOrderLineIdException
    │       └── Infrastructure/
    │           ├── Notifications/      # EmailOrderPlacedNotifier (console stub for DomainEventPublisher)
    │           └── Repositories/       # InMemoryOrderRepository (in-memory OrderRepository)
    └── Shared/
        └── Domain/
            └── ValueObjects/
                └── Money/              # Money VO, Currency enum, InvalidMoneyException
```

---

## 🔄 Order Lifecycle

```text
  ┌───────┐   place()   ┌────────┐   ship()   ┌─────────┐
  │ DRAFT │ ──────────▶ │ PLACED │ ─────────▶ │ SHIPPED │
  └───┬───┘             └───┬────┘            └─────────┘
      │                     │
      │ cancel()            │ cancel()
      │                     ▼
      │               ┌───────────┐
      └──────────────▶│ CANCELLED │
                      └───────────┘
```

- **DRAFT** → initial state; lines can be added, removed, or adjusted
- **PLACED** → records `placedAt`, raises `OrderPlaced`, and locks order lines
- **SHIPPED** / **CANCELLED** → terminal states (no further transitions allowed)

---

## 🧩 Key Domain Concepts

### `Order` (Aggregate Root)

The `Order` entity owns `OrderLine` instances and enforces all aggregate-level invariants:

- Maximum **20 order lines** per order
- Lines can only be modified while the order is in **`DRAFT`** status
- Adding a product that already exists merges its quantity (requires an identical unit price)
- Every line must use the **same currency** as the order
- An empty order **cannot be placed**
- External callers receive `OrderLineView` snapshots rather than mutable `OrderLine` references

### `OrderLine` (Child Entity)

Protected behind the `Order` aggregate root and identified locally by `OrderLineId`:

- Enforces quantity bounds (**1 to 100** per line, both on creation and adjustments)
- Rejects zero unit prices and empty `productId` values

### `Money` & `Currency` (Shared Value Objects)

Immutable, **overflow-safe** monetary arithmetic using integer amounts and backed currency enums (`EGP`, `USD`):

```php
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;
use Src\Shared\Domain\ValueObjects\Money\Money;

$price = Money::of(Currency::EGP, 2500);
$total = $price->multiply(3);   // 7500 EGP
$sum   = $total->add($price);   // 10000 EGP
```

### Identity Value Objects (`OrderId` & `OrderLineId`)

Located under `ValueObjects\Id` and `ValueObjects\LineId`, both wrap time-ordered **UUIDv7** identifiers via `symfony/uid`, normalized to lowercase with strict format validation.

---

## 🚀 Getting Started

### Prerequisites

- **PHP 8.4** (`~8.4.0`)
- **Composer**

### Installation

```bash
git clone https://github.com/YousseifNady/php-ddd-order-management.git
cd php-ddd-order-management
composer install
```

### Run the Demos

Several runnable CLI scenarios are available under `bin/`:

| Script | Scenario |
|---|---|
| [`bin/place-order.php`](bin/place-order.php) | Happy path — creates a draft order with a line item and executes `PlaceOrderUseCase` |
| [`bin/place-empty-order.php`](bin/place-empty-order.php) | Guard check — attempts to place an empty order and catches `InvalidOrderStateException` |
| [`bin/place-order-not-found.php`](bin/place-order-not-found.php) | Missing order — queries `InMemoryOrderRepository` for an unsaved `OrderId` |
| [`bin/place-order-twice.php`](bin/place-order-twice.php) | State transition guard — places an order once, then attempts to place it a second time |

```bash
php bin/place-order.php
php bin/place-empty-order.php
php bin/place-order-not-found.php
php bin/place-order-twice.php
```

Sample output (`php bin/place-order.php`):

```text
Order status before placing: draft
[Email Stub] Order 01a22b87-2309-7342-9bec-888f95bb8e34 placed at 2026-11-30 08:16 AM (1 line(s)).
Order status after placing:  placed
```

> `EmailOrderPlacedNotifier` is a console stub that prints a formatted confirmation message instead of sending a real email.

### Editor Setup (Optional)

The included [`.vscode/settings.json`](.vscode/settings.json) intentionally disables VS Code autocomplete, quick suggestions, and inline AI suggestions (`editor.inlineSuggest.enabled`, `editor.quickSuggestions`, `editor.suggestOnTriggerCharacters`, etc.) so the exercise can be practiced manually without IDE assistance. If you prefer standard editor autocompletion, you can safely delete the `.vscode/` directory.

---

## 🧪 Usage Example

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Src\Modules\Order\Application\UseCases\PlaceOrderUseCase;
use Src\Modules\Order\Domain\Entities\Order;
use Src\Modules\Order\Domain\ValueObjects\Id\OrderId;
use Src\Modules\Order\Infrastructure\Notifications\EmailOrderPlacedNotifier;
use Src\Modules\Order\Infrastructure\Repositories\InMemoryOrderRepository;
use Src\Shared\Domain\ValueObjects\Money\Enums\Currency;
use Src\Shared\Domain\ValueObjects\Money\Money;

// 1. Create a draft order and add line items
$orderId = OrderId::generate();
$order   = Order::create($orderId, Currency::EGP);
$order->addLine('product-001', quantity: 2, unitPrice: Money::of(Currency::EGP, 5000));
$order->addLine('product-002', quantity: 1, unitPrice: Money::of(Currency::EGP, 3000));

// 2. Persist the draft order
$repository = new InMemoryOrderRepository();
$repository->save($order);

// 3. Execute the PlaceOrder use case (transitions status, saves, publishes OrderPlaced)
$useCase = new PlaceOrderUseCase($repository, new EmailOrderPlacedNotifier());
$useCase->execute($orderId->value());
```

---

## 🏛️ Architecture Overview

```text
┌───────────────────────────────────────────────────────────────────┐
│                         Application Layer                         │
│  PlaceOrderUseCase                                                │
│       │                                                           │
│       ├──▶ OrderRepository (domain repository interface)          │
│       └──▶ DomainEventPublisher (application port)                │
├───────────────────────────────────────────────────────────────────┤
│                           Domain Layer                            │
│  Order ◄──── OrderLine         OrderPlaced (domain event)         │
│  OrderId     OrderLineId       OrderLineView (read DTO)           │
│  OrderStatus                   Money / Currency (shared kernel)   │
├───────────────────────────────────────────────────────────────────┤
│                       Infrastructure Layer                        │
│  InMemoryOrderRepository       EmailOrderPlacedNotifier (stub)    │
└───────────────────────────────────────────────────────────────────┘
```

> **Dependency rule**: `Infrastructure` → `Application` → `Domain`. The domain layer has **no framework, database, or HTTP dependencies**; its only external package dependency is `symfony/uid` for UUIDv7 generation and validation in `OrderId` and `OrderLineId`.

---

## ⚠️ Limitations & Next Steps

Because this repository is a focused tactical DDD exercise, the following areas are intentionally left open or simplified:

- **No automated test suite yet** — unit and integration tests (e.g., with PHPUnit or Pest) have not been added
- **Incomplete Application Use Cases** — `ship()` and `cancel()` are enforced on the `Order` entity, but only `PlaceOrderUseCase` exists in the Application layer
- **Stubbed Infrastructure** — `InMemoryOrderRepository` is non-persistent, and `EmailOrderPlacedNotifier` prints to stdout instead of dispatching real emails
- **Primitive Obsession candidates** — `Quantity` and `ProductId` are currently raw `int` / `string` rather than dedicated Value Objects
- **Alternative state modeling** — evaluating the **State pattern** vs. the current `OrderStatus` backed enum
- **Event architecture & reliability** — decoupling event **Publisher/Dispatcher** from individual **Listeners** for multiple subscribers, and applying the **Outbox pattern** to handle persistence succeeding when event publishing fails

---

## 🛠️ Tech Stack

| Component | Choice |
|---|---|
| **Language** | PHP 8.4 (`~8.4.0`) |
| **Identifiers** | `symfony/uid` (`^8.1`, UUIDv7) |
| **Autoloading** | PSR-4 (`Src\` → `src/`) via Composer |
| **Framework** | None — standalone PHP domain & application layers |

---

## 📜 License

This project is licensed under the [MIT License](LICENSE).

---

## 👤 Author

**Yousseif Nady** — [LinkedIn](https://www.linkedin.com/in/yousseif-nady) · [GitHub](https://github.com/YousseifNady)
