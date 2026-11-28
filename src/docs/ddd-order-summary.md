# ملخص تمرين DDD Tactical — Order

PHP 8 من غير Framework ولا قاعدة بيانات — حتى 2026-11-28

## 1. الحالة

| # | الخطوة | الحالة |
|---|---|---|
| 1 | `Money` + `Currency` | ✅ |
| 2 | `OrderId` | ✅ |
| 3 | `OrderLine` + `OrderLineId` | ✅ |
| 4 | `Order` (Aggregate Root) | ✅ |
| 5 | `OrderPlaced` + `pullEvents()` | ✅ |
| 6 | `OrderRepository` + InMemory | ✅ |
| 7 | `PlaceOrderUseCase` | ✅ فاضل سكريبت التشغيل |
| 8 | `Quantity` و `ProductId` كـ Value Objects | مؤجلة |
| 9 | State pattern ومقارنته بالـ enum | مؤجلة |

## 2. الهيكل

```
src/
├── Modules/Order/
│   ├── Domain/          Dtos, Entities, Enums, Events,
│   │                    Exceptions, Repositories, ValueObjects
│   ├── Application/     Exceptions, Ports, UseCases
│   └── Infrastructure/  Notifications, Repositories
└── Shared/Domain/       ValueObjects/Money
```

## 3. دورة `PlaceOrder`

1. الـ Use Case ياخد `string` ويحوّله لـ `OrderId`
2. `findById` — لو `null` يرمي `OrderNotFoundException`
3. `$order->place()`: القواعد، تغيير الحالة، تسجيل الحدث
4. `save`
5. `publish($order->pullEvents())`

## 4. القواعد المستفادة

### Value Objects و Entities
- الـ Value Object immutable ويتأكد من صحة نفسه
- الـ Entity ليها هوية، وتتقارن بالـ ID

### Aggregate Root
- أي تعديل على السطور يعدّي من `Order`
- `Order` هو اللي يولّد `OrderLineId`
- القراءة من برا عن طريق `OrderLineView`
- السؤال: هل لازم يتغيروا في نفس اللحظة عشان قاعدة ماتتكسرش؟
- الكيانات المستقلة (Product, Customer) يتحفظ منها الـ ID بس

### الحالات
- `DRAFT` ← `PLACED` أو `CANCELLED`
- `PLACED` ← `SHIPPED` أو `CANCELLED`
- تعديل السطور في `DRAFT` بس

### Exceptions

| الحالة | النوع |
|---|---|
| قيمة غلط | `InvalidArgumentException` |
| مش مسموح في الحالة الحالية أو بيكسر قاعدة | `DomainException` |
| الأوردر مش موجود (Application) | `RuntimeException` |

### Domain Events
- بيانات بس، واسمها بصيغة الماضي
- لقطة وقت حدوثها
- `Order` يسجّل، والـ Use Case ينشر بعد الحفظ
- `pullEvents()` ترجّع الكل بالترتيب وتفضّي

### Repository
- للـ Aggregate Root بس
- بتتعامل مع الـ `Order` كامل، مش DTO
- الـ interface في `Domain` والتنفيذ في `Infrastructure`
- `findById` ترجّع `?Order` (قرارك، لأن صورة الـ application لسه مش كاملة)

### الـ Layers
- اللي هيشغّل سلوك ياخد الـ object، واللي هيقرا بس ياخد DTO
- الـ Controller مايعرفش الـ Entity
- الـ Use Case ينسّق من غير business rules

## 5. نقط مفتوحة

- [ ] سكريبت تشغيل السيناريو (`bin/place-order.php`)
- [ ] `EmailOrderPlacedNotifier` لسه فاضي
- [ ] لو فيه أكتر من مستمع للحدث: افصل دور الـ Publisher عن الـ Listener
- [ ] docblock `$lines` في `OrderPlaced`: ناقص `use` لـ `OrderLineView`
- [ ] للمستقبل: لو `save` نجحت و `publish` فشلت (Outbox Pattern)

## 6. الخطوة الجاية

1. تطبيق الـ architectures (layered, hexagonal, ...)
2. جزء الـ modular في كورس حسن
3. كورس Michael Guay (DDD في NestJS)
4. كورس الـ Microservices
