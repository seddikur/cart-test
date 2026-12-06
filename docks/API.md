# API расчёта корзины (шаг D)

## Endpoint

`POST /api/cart/calculate`  
`Content-Type: application/json`

### Тело

```json
{
  "items": [{"productId": 201, "qty": 1}],
  "isRegistered": false,
  "promoCode": null,
  "deliveryType": "standard"
}
```

### Ответы

| Код | Когда |
|-----|--------|
| 200 | расчёт ок (`CalculationResult::toArray`) |
| 400 | `InvalidCartException` (пустая корзина, товар и т.п.) |
| 422 | `PromoException` |

## DI

Компонент `cartCalculator` в `config/web.php` и `config/test.php`:
`JsonCatalogRepository(data/)` + `DateTimeImmutable` (MSK).

В тестах дата зафиксирована: `2026-06-15`, чтобы акции/промо из JSON были стабильны.

## Запуск functional

```bash
./vendor/bin/codecept run Functional CartCalculateCest
```
