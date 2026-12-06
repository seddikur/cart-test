<?php

declare(strict_types=1);

namespace app\tests\Unit\core\pricing;

use app\core\pricing\Discount;
use app\core\pricing\Money;
use Codeception\Test\Unit;
use InvalidArgumentException;

/**
 * Unit-тесты Discount: округление скидки вниз (DECISIONS §13).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/pricing/DiscountTest
 */
final class DiscountTest extends Unit
{
    /**
     * 199 × 5% = 9.95 → floor → 9 (в пользу магазина).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testFloorDiscountInFavorOfShop
     */
    public function testFloorDiscountInFavorOfShop(): void
    {
        $discount = Discount::amount(new Money(199), 5);

        self::assertSame(9, $discount->amount());
    }

    /**
     * Цена после скидки: 199 − 9 = 190.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testApplyReturnsPriceAfterFloorDiscount
     */
    public function testApplyReturnsPriceAfterFloorDiscount(): void
    {
        $price = Discount::apply(new Money(199), 5);

        self::assertSame(190, $price->amount());
    }

    /**
     * Ноль процентов: цена без изменений, размер скидки 0.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testZeroPercentKeepsPrice
     */
    public function testZeroPercentKeepsPrice(): void
    {
        $price = Discount::apply(new Money(500), 0);

        self::assertSame(500, $price->amount());
        self::assertSame(0, Discount::amount(new Money(500), 0)->amount());
    }

    /**
     * 100% скидки обнуляет цену.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testHundredPercentZerosPrice
     */
    public function testHundredPercentZerosPrice(): void
    {
        $price = Discount::apply(new Money(500), 100);

        self::assertSame(0, $price->amount());
    }

    /**
     * Отрицательный процент запрещён.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testRejectsNegativePercent
     */
    public function testRejectsNegativePercent(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Discount::amount(new Money(100), -1);
    }

    /**
     * Процент выше 100 запрещён.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/pricing/DiscountTest:testRejectsPercentAboveHundred
     */
    public function testRejectsPercentAboveHundred(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Discount::amount(new Money(100), 101);
    }
}
