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

## Решения по неоднозначностям

Полный список — в [`docks/DECISIONS.md`](docks/DECISIONS.md). Кратко:

| Тема | Решение |
|------|---------|
| Скидка 5% и акция категории | Не суммируются — берётся **максимум** на строку |
| Товар в нескольких категориях | Берётся **максимальная** активная акция |
| Скрытая категория | Её акция не действует, в т.ч. на вложенные |
| Промокод | После скидок строки, к уже уценённой сумме |
| Мин. сумма промокода | По **базовой** сумме корзины (до скидок) |
| Невалидный промокод | HTTP **422** |
| Порог подарка / бесплатной доставки | От суммы **после всех скидок** |
| Экспресс-доставка | **Никогда** не бесплатна |
| Подарок | Не в итоге и не влияет на пороги |
| Деньги | Целые рубли (`int`), скидка строки — `floor` |
| Платежи | По юрлицу товара; доставка пропорционально; остаток округления — во второй платёж |
| Время | `Europe/Moscow`, границы дат включительны |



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
