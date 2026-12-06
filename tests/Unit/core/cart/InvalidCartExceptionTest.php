<?php

declare(strict_types=1);

namespace app\tests\Unit\core\cart;

use app\core\cart\InvalidCartException;
use Codeception\Test\Unit;

/**
 * Unit-тесты InvalidCartException (входные ошибки корзины → HTTP 400).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest
 */
final class InvalidCartExceptionTest extends Unit
{
    /**
     * Сообщение о пустой корзине.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest:testEmptyCartMessage
     */
    public function testEmptyCartMessage(): void
    {
        self::assertStringContainsString('пуста', InvalidCartException::emptyCart()->getMessage());
    }

    /**
     * Сообщение о неверном id товара.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest:testInvalidProductIdMessage
     */
    public function testInvalidProductIdMessage(): void
    {
        self::assertStringContainsString('Id товара', InvalidCartException::invalidProductId()->getMessage());
    }

    /**
     * Сообщение о неверном qty.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest:testInvalidQtyMessage
     */
    public function testInvalidQtyMessage(): void
    {
        self::assertStringContainsString('101', InvalidCartException::invalidQty(101)->getMessage());
    }

    /**
     * Сообщение «товар не найден».
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest:testProductNotFoundMessage
     */
    public function testProductNotFoundMessage(): void
    {
        self::assertStringContainsString('999', InvalidCartException::productNotFound(999)->getMessage());
    }

    /**
     * Сообщение о типе доставки.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/cart/InvalidCartExceptionTest:testInvalidDeliveryTypeMessage
     */
    public function testInvalidDeliveryTypeMessage(): void
    {
        self::assertStringContainsString('drone', InvalidCartException::invalidDeliveryType('drone')->getMessage());
    }
}
