<?php

declare(strict_types=1);

namespace app\core\cart;

/**
 * Ошибка входных данных корзины → на API станет HTTP 400.
 */
final class InvalidCartException extends \RuntimeException
{
    /** Корзина пуста. */
    public static function emptyCart(): self
    {
        return new self('Корзина пуста.');
    }

    /** Некорректный id товара. */
    public static function invalidProductId(): self
    {
        return new self('Id товара должен быть целым числом >= 1.');
    }

    /** Некорректное количество. */
    public static function invalidQty(int $productId): self
    {
        return new self("Количество для товара {$productId} должно быть целым числом >= 1.");
    }

    /** Товар не найден в каталоге. */
    public static function productNotFound(int $productId): self
    {
        return new self("Товар {$productId} не найден в каталоге.");
    }

    /** Неизвестный тип доставки. */
    public static function invalidDeliveryType(string $type): self
    {
        return new self("Неизвестный тип доставки: «{$type}».");
    }
}
