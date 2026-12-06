# Расчёт корзины (Yii2)

Сервис считает корзину магазина спортивного питания: скидки, промокод, доставку, подарок и разбиение оплаты на два юрлица.

## Запуск

```bash
docker compose up -d
```

Приложение: http://localhost:8000

```bash
composer tests
```


## Планируемая структура

```
config/web.php
controllers/
  SiteController.php
  api/CartController.php
views/site/index.php
web/js/cart.js
src/
  core/
    pricing/     Money, Discount
    promo/       PromoCode, PromoException
    cart/        CartItem, CalculationResult, InvalidCartException
    catalog/     Category, Product, CategoryTree
    delivery/    DeliveryCalculator
    payment/     PaymentSplitter
  services/      CartCalculator
  repositories/  JsonCatalogRepository
data/
  catalog.json
  promos.json
```
## Тесты

Сначала (один раз после клонирования / смены suites):

```bash
./vendor/bin/codecept build
```

Все тесты проекта:

```bash
composer tests
```


Money / Discount 

```bash
./vendor/bin/codecept run Unit core/pricing
./vendor/bin/codecept run Unit core/pricing/MoneyTest
./vendor/bin/codecept run Unit core/pricing/DiscountTest
```

Один метод: `Unit core/pricing/MoneyTest:testStoresIntegerRubles` (см. PHPDoc в тестах).

Product / Category / CategoryTree 

```bash
./vendor/bin/codecept run Unit core/catalog
./vendor/bin/codecept run Unit core/catalog/ProductTest
./vendor/bin/codecept run Unit core/catalog/CategoryTest
./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest
```

Один метод: `Unit core/catalog/CategoryTreeTest:testTakesMaximumAmongActiveSales` (см. PHPDoc в тестах).

PromoCode / PromoException 

```bash
./vendor/bin/codecept run Unit core/promo
./vendor/bin/codecept run Unit core/promo/PromoCodeTest
./vendor/bin/codecept run Unit core/promo/PromoExceptionTest
```

Один метод: `Unit core/promo/PromoCodeTest:testAssertFailsWhenBaseBelowMin` (см. PHPDoc в тестах).

CartItem / InvalidCartException (B4, валидность входа → HTTP 400):

```bash
./vendor/bin/codecept run Unit core/cart
./vendor/bin/codecept run Unit core/cart/CartItemTest
./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest
```

Один метод: `Unit core/cart/CartItemTest:testListFromPayloadRejectsEmpty` (см. PHPDoc в тестах).


DeliveryCalculator 

```bash
./vendor/bin/codecept run Unit core/delivery
./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest
```

Один метод: `Unit core/delivery/DeliveryCalculatorTest:testExpressNeverFree` (см. PHPDoc в тестах).

PaymentSplitter

```bash
./vendor/bin/codecept run Unit core/payment
./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest
```

Один метод: `Unit core/payment/PaymentSplitterTest:testRoundingRemainderGoesToSecond` (см. PHPDoc в тестах).


CartCalculator + JSON (C, склейка правил):

```bash
./vendor/bin/codecept run Unit services/CartCalculatorTest
```

Один метод: `Unit services/CartCalculatorTest:testPromoAfterLineDiscount` (см. PHPDoc в тестах).

Данные: `data/catalog.json`, `data/promos.json`.


API + DI (D):

```bash
./vendor/bin/codecept run Functional CartCalculateCest
```

Один метод: `Functional CartCalculateCest:calculateHappyPath` (см. PHPDoc в тесте).

Endpoint: `POST /api/cart/calculate` (JSON). Компонент `cartCalculator` в `config/web.php`.



