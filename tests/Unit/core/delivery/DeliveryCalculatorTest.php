<?php

declare(strict_types=1);

namespace app\tests\Unit\core\delivery;

use app\core\cart\InvalidCartException;
use app\core\delivery\DeliveryCalculator;
use app\core\pricing\Money;
use Codeception\Test\Unit;

/**
 * Unit-тесты DeliveryCalculator: доставка и подарок (DECISIONS §8–11).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest
 */
final class DeliveryCalculatorTest extends Unit
{
    private DeliveryCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new DeliveryCalculator();
    }

    /**
     * Ниже порога бесплатной доставки — платная ordinary.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testStandardPaidBelowThreshold
     */
    public function testStandardPaidBelowThreshold(): void
    {
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::FREE_DELIVERY_FROM - 1),
            DeliveryCalculator::TYPE_STANDARD,
        );

        self::assertSame(DeliveryCalculator::STANDARD_COST, $result->cost()->amount());
        self::assertFalse($result->hasGift());
    }

    /**
     * На пороге бесплатной доставки — 0 ₽ для standard (§9).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testStandardFreeAtThreshold
     */
    public function testStandardFreeAtThreshold(): void
    {
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::FREE_DELIVERY_FROM),
            DeliveryCalculator::TYPE_STANDARD,
        );

        self::assertSame(0, $result->cost()->amount());
    }

    /**
     * Экспресс никогда не бесплатен, даже выше порога (§10).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testExpressNeverFree
     */
    public function testExpressNeverFree(): void
    {
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::FREE_DELIVERY_FROM + 10_000),
            DeliveryCalculator::TYPE_EXPRESS,
        );

        self::assertSame(DeliveryCalculator::EXPRESS_COST, $result->cost()->amount());
    }

    /**
     * Ниже порога подарка — подарка нет (§8).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testNoGiftBelowThreshold
     */
    public function testNoGiftBelowThreshold(): void
    {
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::GIFT_FROM - 1),
            DeliveryCalculator::TYPE_STANDARD,
        );

        self::assertNull($result->giftProductId());
    }

    /**
     * На пороге подарка — выдаётся gift product id (§8).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testGiftAtThreshold
     */
    public function testGiftAtThreshold(): void
    {
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::GIFT_FROM),
            DeliveryCalculator::TYPE_STANDARD,
        );

        self::assertSame(DeliveryCalculator::GIFT_PRODUCT_ID, $result->giftProductId());
        self::assertTrue($result->hasGift());
    }

    /**
     * Подарок не меняет стоимость доставки (не в сумме заказа, §11).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testGiftDoesNotChangeDeliveryCost
     */
    public function testGiftDoesNotChangeDeliveryCost(): void
    {
        $withGift = $this->calculator->calculate(
            new Money(DeliveryCalculator::GIFT_FROM),
            DeliveryCalculator::TYPE_STANDARD,
        );
        $expressWithGift = $this->calculator->calculate(
            new Money(DeliveryCalculator::GIFT_FROM),
            DeliveryCalculator::TYPE_EXPRESS,
        );

        // порог подарка >= порога free delivery → standard 0, express платный
        self::assertSame(0, $withGift->cost()->amount());
        self::assertSame(DeliveryCalculator::EXPRESS_COST, $expressWithGift->cost()->amount());
        self::assertTrue($withGift->hasGift());
        self::assertTrue($expressWithGift->hasGift());
    }

    /**
     * Неизвестный тип доставки → InvalidCartException.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testRejectsUnknownDeliveryType
     */
    public function testRejectsUnknownDeliveryType(): void
    {
        $this->expectException(InvalidCartException::class);

        $this->calculator->calculate(new Money(1000), 'drone');
    }

    /**
     * Пороги завязаны на переданную сумму «после скидок», не на базу (§8–9).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/delivery/DeliveryCalculatorTest:testUsesProvidedAfterDiscountSum
     */
    public function testUsesProvidedAfterDiscountSum(): void
    {
        // имитация: база была высокой, после скидок — ниже free delivery
        $result = $this->calculator->calculate(
            new Money(DeliveryCalculator::FREE_DELIVERY_FROM - 100),
            DeliveryCalculator::TYPE_STANDARD,
        );

        self::assertSame(DeliveryCalculator::STANDARD_COST, $result->cost()->amount());
    }
}
