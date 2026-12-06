<?php

declare(strict_types=1);

namespace app\tests\Unit\core\cart;

use app\core\cart\CartItem;
use app\core\cart\InvalidCartException;
use Codeception\Test\Unit;

/**
 * Unit-тесты CartItem: валидность productId/qty и разбор payload.
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/cart/CartItemTest
 */
final class CartItemTest extends Unit
{
    /**
     * Валидная позиция хранит id и qty.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testStoresProductIdAndQty
     */
    public function testStoresProductIdAndQty(): void
    {
        $item = new CartItem(101, 2);

        self::assertSame(101, $item->productId());
        self::assertSame(2, $item->qty());
    }

    /**
     * productId < 1 → InvalidCartException.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testRejectsInvalidProductId
     */
    public function testRejectsInvalidProductId(): void
    {
        $this->expectException(InvalidCartException::class);

        new CartItem(0, 1);
    }

    /**
     * qty < 1 → InvalidCartException.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testRejectsInvalidQty
     */
    public function testRejectsInvalidQty(): void
    {
        $this->expectException(InvalidCartException::class);

        new CartItem(101, 0);
    }

    /**
     * Пустой список позиций → пустая корзина.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testListFromPayloadRejectsEmpty
     */
    public function testListFromPayloadRejectsEmpty(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('пуста');

        CartItem::listFromPayload([]);
    }

    /**
     * Успешный разбор нескольких строк.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testListFromPayloadParsesRows
     */
    public function testListFromPayloadParsesRows(): void
    {
        $items = CartItem::listFromPayload([
            ['productId' => 101, 'qty' => 2],
            ['productId' => '201', 'qty' => '1'],
        ]);

        self::assertCount(2, $items);
        self::assertSame(101, $items[0]->productId());
        self::assertSame(2, $items[0]->qty());
        self::assertSame(201, $items[1]->productId());
        self::assertSame(1, $items[1]->qty());
    }

    /**
     * Строка без productId → ошибка.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testFromPayloadRowRejectsMissingProductId
     */
    public function testFromPayloadRowRejectsMissingProductId(): void
    {
        $this->expectException(InvalidCartException::class);

        CartItem::fromPayloadRow(['qty' => 1]);
    }

    /**
     * Строка с qty = 0 → ошибка.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testFromPayloadRowRejectsZeroQty
     */
    public function testFromPayloadRowRejectsZeroQty(): void
    {
        $this->expectException(InvalidCartException::class);

        CartItem::fromPayloadRow(['productId' => 101, 'qty' => 0]);
    }

    /**
     * Дробный / нечисловой qty → ошибка.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/CartItemTest:testFromPayloadRowRejectsNonIntegerQty
     */
    public function testFromPayloadRowRejectsNonIntegerQty(): void
    {
        $this->expectException(InvalidCartException::class);

        CartItem::fromPayloadRow(['productId' => 101, 'qty' => '1.5']);
    }
}
