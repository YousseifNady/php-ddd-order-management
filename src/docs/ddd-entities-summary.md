# ملخص: DDD Tactical، الـ Entities (OrderLine) والطريق لـ Order كـ Aggregate Root

تمرين standalone بـ PHP 8، من غير Laravel ولا DB.
القواعد: `readonly` و enums، constructor خاص + named constructors، من غير setters، التعديل بأفعال بيزنس مش `setX`.

---

## 1) وصلنا لفين

| الخطوة | الحالة |
|---|---|
| 1. `Money` VO | خلصت، وزادت عليها `multiply` و`isZero` |
| 2. `OrderId` VO | خلصت |
| 3. `OrderLine` Entity | **خلصت** بعد مراجعة كذا جولة |
| 4. `Order` Aggregate Root (Draft/Placed/Shipped/Cancelled) | **الجاية** |
| 5. `OrderPlaced` domain event + `pullEvents()` | بعدها |
| 6. `OrderRepository` interface + InMemory | بعدها |
| 7. `PlaceOrderUseCase` | بعدها |

---

## 2) Entity vs Value Object

| | Value Object | Entity |
|---|---|---|
| الهوية | مفيش، القيمة هي الهوية | عنده identity ثابتة |
| المساواة | بالقيمة (كل الحقول) | بالـ id بس |
| التغيير | immutable، بتستبدله بواحد جديد | الـ state بتتغير مع بقاء نفس الهوية |
| من التمرين | `Money`، `OrderId` | `Order`، `OrderLine` |

**اختبار عملي:** لو اتنين عندهم نفس البيانات بالظبط، هل هما نفس الحاجة ويينفع أبدل واحد بالتاني؟
- `Money(100, EGP)` و`Money(100, EGP)`: أيوه، يبقى VO.
- `Order #123` اتغير فيه items وstatus، لسه نفس الأوردر، يبقى Entity.
- `OrderLine`: **حسب القرار.**

**ملاحظات مهمة:**
- `OrderLine` في تصميمات كتير بتبقى VO (بتستبدل السطر كله). اخترناها Entity في التمرين لأن عندنا سيناريو إن سطر معين جوه الأوردر تتغير كميته وهو محتفظ بهويته.
- هوية `OrderLine` **local جوه الـ Order**: `OrderLineID` مش unique في السيستم كله، ومحدش بره الـ Aggregate بيوصل للسطر مباشرة.
- `OrderId` نفسه VO، لكن وظيفته يمثّل هوية Entity. الاتنين مش متناقضين.
- المساواة في الـ Entity بـ **id بس**، حتى لو باقي الحقول مختلفة.

---

## 3) تصميم `OrderLine`

**الحقول:**
- `id` (`OrderLineID`): `readonly`
- `productId` (`string`): `readonly` (عمره ما بيتغير؛ reference بالـ id بس مش object من Aggregate تاني)
- `quantity` (`int`): **non-readonly** لأنها الـ state اللي بتتغير
- `unitPrice` (`Money`)

**القاعدة العامة:** اللي بيتغير مش `readonly`، واللي ثابت `readonly`.

**قواعد البيزنس (invariants):**
1. الكمية بين 1 و100، دايماً (في الإنشاء وبعد أي تعديل).
2. `unitPrice` أكبر من صفر.
3. `productId` مش فاضي.
4. `$by` في الزيادة والنقصان بين 1 و`MAX_QUANTITY`، برسالة خطأ خاصة بيه (`invalidQuantityChange`).
5. لو أي عملية فشلت، الـ state يفضل زي ما هو.
6. المساواة بالـ id بس.

**الأفعال:** `create(...)`, `increaseQuantity(int $by)`, `decreaseQuantity(int $by)`, `total(): Money`, `equals(OrderLine $other): bool`, `hasId(OrderLineID $id): bool`.

---

## 4) الأخطاء اللي ظهرت واتعلمنا منها

1. **`equals` بالـ `===` على الـ id:** بتقارن الـ instance مش القيمة، فاتنين `OrderLineID` بنفس القيمة يطلعوا مش متساويين. الصح `$this->id->equals($other->id)` (بتستخدم `equals` بتاعة الـ VO).
2. **Feature Envy في `total()`:** `OrderLine` سحبت الـ amount من `Money` وضربته بنفسها فضاعت الـ currency. الصح: `OrderLine::total()` بتقرر **إيه** يتحسب (سعر × كمية)، و`Money::multiply` بتعرف **إزاي** تضرب. وشلنا `value()` من `Money` عشان مفيش حاجة تغري حد يحسب من بره.
3. **`$this->quantity++` جوه الـ assert:** بتزوّد الكمية وإنت لسه بتتحقق (ممكن تزوّدها مرتين). النمط الصح دايماً: **احسب القيمة الجديدة، اتحقق منها، وبعدين assign.** كده الفشل مبيسيبش state نص نص.
4. **`readonly` على حقل بيتغير:** `private readonly int $quantity` ثم `quantity++` بتطلع `Error`. والعكس: `productId` اللي مبيتغيرش لازم يبقى `readonly`.
5. **الـ integer overflow في PHP:** مبيرميش exception، بيحوّل النتيجة لـ `float` بصمت، فـ `try/catch` حوالين الضرب ملهاش لازمة. الصح تتحقق **قبل** الضرب:
   - factor سالب: ارفضه.
   - factor صفر: ارجع صفر (قبل `intdiv` عشان القسمة على صفر).
   - `amount > intdiv(PHP_INT_MAX, factor)`: overflow.
6. **الصفر مبلغ مشروع:** غيّرنا `Money` لـ `< 1` غلط فكسرت `Money::of(EGP, 0)` و`multiply(0)`. قاعدة "السعر > 0" مسؤولية `OrderLine` مش `Money`، و`Money` بتوفر `isZero()`.
7. **الـ typed property قبل ما تتهيّأ:** استدعاء `$this->isAmountZero()` في الـ constructor قبل `$this->unitPrice = ...` بيعمل crash. اتحقق على الـ **parameters** قبل أي assign.
8. **validation منفصل للـ `$by`:** استخدام `assertQuantityRangeIsOk($by)` كانت هترمي `lessThanMinQuantity` على مقدار تغيير مش كمية. فصلنا `assertQuantityChangeIsValid`.
9. **`empty('0')` فخ:** بترجع `true` على الـ id `"0"`، ومسافات بس بتعدّي. الأدق `trim($productId) === ''`.
10. **`hasId` جنب `equals`:** `equals(OrderLine)` لما معاك Entity، و`hasId(OrderLineID)` لما معاك id بس (هتحتاجها في `Order`). وبدل `getId()` عشان المقارنة تتم جوه السطر مش بره (نفس مبدأ `multiply`).

---

## 5) أسئلة التفكير وإجاباتها المصحّحة

### ليه `OrderLine` معندوش `orderId`؟

**جوابك:** عشان بنتعامل معاه عن طريق `Order`، ومش بصمم DB، والـ FK شغل الـ persistence.

**التصحيح:**
- الفكرة صح: العلاقة بتتعبّر عنها بالاحتواء (الـ `Order` شايل السطور).
- **غياب `orderId` مش هو اللي بيجبر التعامل عن طريق `Order`.** `increaseQuantity` هي `public`، فأي كود معاه reference للسطر يقدر ينادّيها، سواء فيه `orderId` أو لأ. `orderId` مش بيفتح الباب ولا بيقفله.
- اللي بيعمله `orderId` إنه بيلمّح للتصميم: لو السطر شايل `orderId` بيتشجّع التعامل معاه كأنه كيان مستقل (`OrderLineRepository::find()` ثم `increaseQuantity()` من غير ما الـ `Order` يعرف)، وده بيكسر الـ Aggregate. فغيابه **إشارة تصميم**.
- **الحماية الفعلية:**
  1. الـ `Order` مبيرجّعش `OrderLine` حية لبره (يرجّع snapshot/DTO بدالها).
  2. الـ Repository للـ Aggregate Root بس (`OrderRepository`)، مفيش `OrderLineRepository`.

### مين ينادي `increaseQuantity`؟

**جوابك:** `Order` بس، لأن فيه validations إضافية.

**التصحيح:** صح. السطر بيحمي قواعده **المحلية** بس (الكمية 1 لـ 100). القواعد اللي بتشمل **أكتر من سطر** أو **حالة الأوردر** مسؤولية الـ Root:
- الأوردر لازم يكون `Draft`.
- العملة موحدة.
- المنتج مش بيتكرر.
- حد أقصى لعدد السطور.

وده معنى إن السطر لوحده "في الهواء" وإن `Order` هو اللي بيظبط أموره. وده اللي بيبرر وجود الـ Aggregate Root.

---

## 6) المبادئ اللي تاخدها معاك

- الـ Entity بتتعرّف بالـ identity، والمساواة بالـ id بس.
- الـ constructor خاص، وأي كائن يتولد **valid** ويفضل valid بعد كل عملية.
- التعديل بأفعال بيزنس (`increaseQuantity`) مش setters.
- **احسب → اتحقق → assign**، عشان الفشل مبيسيبش state نص نص.
- اتحقق على الـ parameters قبل ما تلمس الـ state.
- اللي ممكن يتغير مش `readonly`، واللي ثابت `readonly`.
- "اسأل الـ object" (`hasId`, `multiply`) أحسن من "اسحب منه البيانات واحسب بره" (Feature Envy).
- كل قاعدة تتحط في المكان اللي يملك المعلومة اللازمة ليها: قاعدة السطر في السطر، وقاعدة الأوردر في الأوردر.
- حماية الـ Aggregate مبتجيش من غياب حقل، بتيجي من **عدم تسريب الـ internals** (مفيش live entity references بره، وrepository للـ Root بس).

---

## 7) الخطوة الجاية: تمرين `Order` كـ Aggregate Root

**المطلوب:**
- `Order` + `OrderStatus` enum (`Draft`, `Placed`, `Shipped`, `Cancelled`).
- Private constructor + `Order::draft(OrderId, Currency)`.
- حقول: `OrderId` (readonly)، `Currency` (readonly)، `status`، `lines` (private).
- أفعال: `addLine(OrderLineID, string $productId, int $quantity, Money $unitPrice)`, `increaseLineQuantity` و`decreaseLineQuantity` (أو `changeLineQuantity`), `removeLine(OrderLineID)`, `place()`, `ship()`, `cancel()`, `total(): Money`, `equals(Order $other)` بالـ `OrderId`.

**قواعد البيزنس:**
1. الأوردر بيتعمل `Draft` وفاضي.
2. السطور تتعدّل (إضافة، تعديل كمية، حذف) في `Draft` بس.
3. كل السطور بعملة الأوردر.
4. إضافة منتج موجود: **ماتعملش سطر مكرر**، زوّد كمية السطر الموجود (هتحتاج تضيف سلوك لـ `OrderLine` من غير ما تكشف بياناتها).
5. الحد الأقصى 20 سطر.
6. `place()` من `Draft` بس، ولازم سطر واحد على الأقل.
7. `ship()` من `Placed` بس.
8. `cancel()` من `Draft` أو `Placed`، مش من `Shipped` ولا `Cancelled`.
9. `removeLine` و`changeLineQuantity` على سطر مش موجود: exception.
10. `total()` = مجموع `total()` للسطور بـ `Money::add`، والأوردر الفاضي يرجّع صفر بعملة الأوردر.
11. أي عملية بتفشل ماتسيبش الـ state نص نص.

**أسئلة تفكير:**
- لو محتاج تعرض السطور لبره، إيه اللي ترجّعه عشان محدش يعدّل السطر؟
- أنهي قواعد من دي ملهاش مكان في `OrderLine` أصلاً؟

**ممنوع:** setters، public properties، رجوع `OrderLine` الحية، logic بتاع الأوردر بره الـ class.

---

## Appendix: النسخة النهائية من الكود

> فيها التعديلات الصغيرة الأخيرة اللي اتفقنا عليها (`trim`، return types). تأكد إنها مطبقة عندك.

### `OrderLine`

```php
<?php

declare(strict_types=1);

namespace Src\Entities\Order\Line;

use Src\ValueObjects\Order\Line\OrderLineID;
use Src\ValueObjects\Money\Money;
use Src\Entities\Order\Line\Exceptions\InvalidOrderLineException;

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
        $this->assertQuantityRangeIsOk($quantity);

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

    public function equals(OrderLine $other): bool
    {
        return $this->id->equals($other->id);
    }

    public function hasId(OrderLineID $id): bool
    {
        return $this->id->equals($id);
    }

    public function increaseQuantity(int $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity + $by;

        $this->assertQuantityRangeIsOk($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function decreaseQuantity(int $by): void
    {
        $this->assertQuantityChangeIsValid($by);

        $newQuantity = $this->quantity - $by;

        $this->assertQuantityRangeIsOk($newQuantity);

        $this->quantity = $newQuantity;
    }

    public function total(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }

    private function assertQuantityRangeIsOk(int $quantity): void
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
        if (trim($productId) === '') {
            throw InvalidOrderLineException::emptyProductId();
        }
    }
}
```

### `Money`

```php
<?php

declare(strict_types=1);

namespace Src\ValueObjects\Money;

use Src\ValueObjects\Money\Enums\Currency;
use Src\ValueObjects\Money\Exceptions\InvalidMoneyException;

final class Money
{
    private readonly Currency $currency;
    private readonly int $amount;

    private function __construct(Currency $currency, int $amount)
    {
        $this->assertNonNegative($amount);

        $this->currency = $currency;
        $this->amount = $amount;
    }

    public static function of(Currency $currency, int $amount): Money
    {
        return new self($currency, $amount);
    }

    public function add(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw InvalidMoneyException::currencyMismatch($this->currency, $other->currency);
        }

        if ($other->amount > PHP_INT_MAX - $this->amount) {
            throw InvalidMoneyException::overflow();
        }

        return new self($this->currency, $this->amount + $other->amount);
    }

    public function multiply(int $factor): Money
    {
        if ($factor < 0) {
            throw InvalidMoneyException::negativeFactor($factor);
        }

        if ($factor === 0) {
            return new self($this->currency, 0);
        }

        if ($this->amount > intdiv(PHP_INT_MAX, $factor)) {
            throw InvalidMoneyException::overflow();
        }

        return new self($this->currency, $this->amount * $factor);
    }

    public function equals(Money $other): bool
    {
        return $this->currency === $other->currency
            && $this->amount === $other->amount;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    private function assertNonNegative(int $amount): void
    {
        if ($amount < 0) {
            throw InvalidMoneyException::negativeAmount($amount);
        }
    }
}
```

### Exceptions المطلوبة

```php
// InvalidOrderLineException
lessThanMinQuantity(), greaterThanMaxQuantity(), zeroUnitPrice(),
invalidQuantityChange(int $by), emptyProductId()

// InvalidMoneyException
currencyMismatch(...), overflow(), negativeAmount(int), negativeFactor(int)
```
