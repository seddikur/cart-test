<?php

declare(strict_types=1);

namespace app\tests\Unit\core\pricing;

use app\core\pricing\Money;
use Codeception\Test\Unit;
use InvalidArgumentException;

/**
 * Unit-тесты Money: целые рубли без float (DECISIONS §12).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/pricing/MoneyTest
 */
final class MoneyTest extends Unit
{
    /**
     * Хранит сумму как int в рублях.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testStoresIntegerRubles
     */
    public function testStoresIntegerRubles(): void
    {
        $money = new Money(199);

        self::assertSame(199, $money->amount());
    }

    /**
     * Отрицательная сумма запрещена.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testRejectsNegativeAmount
     */
    public function testRejectsNegativeAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(-1);
    }

    /**
     * Сложение двух сумм.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testAdd
     */
    public function testAdd(): void
    {
        $sum = (new Money(100))->add(new Money(50));

        self::assertSame(150, $sum->amount());
    }

    /**
     * Вычитание без ухода в минус.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testSubtract
     */
    public function testSubtract(): void
    {
        $diff = (new Money(100))->subtract(new Money(30));

        self::assertSame(70, $diff->amount());
    }

    /**
     * Вычитание, дающее отрицательный результат, запрещено.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testSubtractBelowZeroFails
     */
    public function testSubtractBelowZeroFails(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Money(10))->subtract(new Money(20));
    }

    /**
     * Умножение на количество (строка корзины).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testMultiplyByQuantity
     */
    public function testMultiplyByQuantity(): void
    {
        $line = (new Money(199))->multiply(3);

        self::assertSame(597, $line->amount());
    }

    /**
     * Количество должно быть >= 1.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/MoneyTest:testMultiplyByNonPositiveFails
     */
    public function testMultiplyByNonPositiveFails(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Money(100))->multiply(0);
    }
}
