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


```bash
./vendor/bin/codecept run Unit core/pricing/MoneyTest --env php-builtin
./vendor/bin/codecept run Unit core/pricing/DiscountTest --env php-builtin
```


