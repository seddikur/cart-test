<?php

declare(strict_types=1);

namespace app\tests\Unit\core\payment;

use app\core\payment\PaymentSplitter;
use app\core\pricing\Money;
use Codeception\Test\Unit;
use InvalidArgumentException;

/**
 * Unit-тесты PaymentSplitter: платежи по юрлицам (DECISIONS §14–16).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest
 */
final class PaymentSplitterTest extends Unit
{
    private PaymentSplitter $splitter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->splitter = new PaymentSplitter();
    }

    /**
     * Без доставки платежи равны суммам товаров по юрлицам (§14).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testSplitGoodsWithoutDelivery
     */
    public function testSplitGoodsWithoutDelivery(): void
    {
        $split = $this->splitter->split(
            [1 => 1000, 2 => 2500],
            new Money(0),
        );

        self::assertSame(1000, $split->first()->amount());
        self::assertSame(2500, $split->second()->amount());
    }

    /**
     * Доставка делится пропорционально стоимости товаров (§15).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testDeliverySplitProportionally
     */
    public function testDeliverySplitProportionally(): void
    {
        // G1=1000, G2=2000, D=300 → d1=100, d2=200
        $split = $this->splitter->split(
            [1 => 1000, 2 => 2000],
            new Money(300),
        );

        self::assertSame(1100, $split->first()->amount());
        self::assertSame(2200, $split->second()->amount());
    }

    /**
     * Остаток округления доставки уходит во второй платёж (§16).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testRoundingRemainderGoesToSecond
     */
    public function testRoundingRemainderGoesToSecond(): void
    {
        // G1=1, G2=2, D=100 → d1=intdiv(100,3)=33, d2=67
        $split = $this->splitter->split(
            [1 => 1, 2 => 2],
            new Money(100),
        );

        self::assertSame(1 + 33, $split->first()->amount());
        self::assertSame(2 + 67, $split->second()->amount());
        self::assertSame(103, $split->first()->amount() + $split->second()->amount());
    }

    /**
     * Сумма платежей строго равна товары + доставка (§16).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testPaymentsSumEqualsGrandTotal
     */
    public function testPaymentsSumEqualsGrandTotal(): void
    {
        $goods = [1 => 1990, 2 => 347];
        $delivery = 700;
        $split = $this->splitter->split($goods, new Money($delivery));

        self::assertSame(
            $goods[1] + $goods[2] + $delivery,
            $split->first()->amount() + $split->second()->amount(),
        );
    }

    /**
     * Только первое юрлицо: вся доставка ему (доля 100%), второй = 0.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testOnlyFirstEntity
     */
    public function testOnlyFirstEntity(): void
    {
        $split = $this->splitter->split([1 => 5000], new Money(300));

        self::assertSame(5300, $split->first()->amount());
        self::assertSame(0, $split->second()->amount());
    }

    /**
     * Только второе юрлицо: товары и доставка на втором.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testOnlySecondEntity
     */
    public function testOnlySecondEntity(): void
    {
        $split = $this->splitter->split([2 => 5000], new Money(300));

        self::assertSame(0, $split->first()->amount());
        self::assertSame(5300, $split->second()->amount());
    }

    /**
     * toArray отдаёт оба юрлица.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testToArrayShape
     */
    public function testToArrayShape(): void
    {
        $split = $this->splitter->split([1 => 100, 2 => 200], new Money(0));

        self::assertSame(
            [
                ['legalEntityId' => 1, 'amount' => 100],
                ['legalEntityId' => 2, 'amount' => 200],
            ],
            $split->toArray(),
        );
    }

    /**
     * Неизвестное юрлицо запрещено.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/payment/PaymentSplitterTest:testRejectsUnknownEntity
     */
    public function testRejectsUnknownEntity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->splitter->split([3 => 100], new Money(0));
    }
}
