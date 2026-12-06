# Vue-страница корзины (шаг E)

Главная (`site/index`) монтирует Vue 3 (CDN) из `web/js/cart.js`.

## Возможности

- выбор товара из справочника (как в `data/catalog.json`)
- кол-во, add/remove строк
- зарегистрирован / промокод / ordinary|express
- вызов `POST /api/cart/calculate`
- таблицы строк, итогов, платежей; опционально сырой JSON
- ошибки API (400/422) в alert

## Файлы

```
views/site/index.php
web/js/cart.js
```
