<?php

declare(strict_types=1);

namespace app\tests\Unit\services;

use app\core\cart\InvalidCartException;
use app\core\delivery\DeliveryCalculator;
use app\core\promo\PromoException;
use app\repositories\JsonCatalogRepository;
use app\services\CartCalculator;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Интеграционные unit-тесты оркестратора CartCalculator (все DECISIONS).
 *
 * Весь класс: ./vendor/bin/codecept run Unit services/CartCalculatorTest
 */
final class CartCalculatorTest extends Unit
{
    private CartCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $repo = new JsonCatalogRepository(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'data');
        $now = new DateTimeImmutable('2026-06-15 12:00:00', new DateTimeZone('Europe/Moscow'));
        $this->calculator = new CartCalculator($repo, $now);
    }

    /**
     * Гостевая корзина: акция категории на мерч 15%, без промо.
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testGuestWithCategorySale
     */
    public function testGuestWithCategorySale(): void
    {
        // 201: 1500, категория мерч 15% → floor(225)=225, line=1275
        $result = $this->calculator->calculate(
            items: [['productId' => 201, 'qty' => 1]],
            isRegistered: false,
            promoCode: null,
            deliveryType: DeliveryCalculator::TYPE_STANDARD,
        )->toArray();

        self::assertSame(1500, $result['lines'][0]['lineBase']);
        self::assertSame(15, $result['lines'][0]['lineDiscountPercent']);
        self::assertSame(1275, $result['lines'][0]['lineTotal']);
        self::assertSame(1500, $result['totals']['itemsBase']);
        self::assertSame(1275, $result['totals']['itemsAfterDiscounts']);
        self::assertSame(DeliveryCalculator::STANDARD_COST, $result['totals']['delivery']);
        self::assertSame(1275 + DeliveryCalculator::STANDARD_COST, $result['totals']['grandTotal']);
        self::assertNull($result['giftProductId']);
    }

    /**
     * §1: зарегистрированный 5% и акция 15% → берётся max=15, не сумма.
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testRegisteredTakesMaxNotSum
     */
    public function testRegisteredTakesMaxNotSum(): void
    {
        $result = $this->calculator->calculate(
            items: [['productId' => 201, 'qty' => 1]],
            isRegistered: true,
        )->toArray();

        self::assertSame(15, $result['lines'][0]['lineDiscountPercent']);
        self::assertSame(1275, $result['lines'][0]['lineTotal']);
    }

    /**
     * Акция родителя на вложенную категорию (протеин ← спортпит 10%).
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testNestedCategorySale
     */
    public function testNestedCategorySale(): void
    {
        // 101: 1990 × 10% → 199, line=1791
        $result = $this->calculator->calculate(
            items: [['productId' => 101, 'qty' => 1]],
            isRegistered: false,
        )->toArray();

        self::assertSame(10, $result['lines'][0]['lineDiscountPercent']);
        self::assertSame(1791, $result['lines'][0]['lineTotal']);
    }

    /**
     * Промокод после скидки строки; порог по базе (§4, §6).
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testPromoAfterLineDiscount
     */
    public function testPromoAfterLineDiscount(): void
    {
        // base 1500, after 15% = 1275, promo SPORT10 → floor(127.5)=127 → 1148
        $result = $this->calculator->calculate(
            items: [['productId' => 201, 'qty' => 1]],
            isRegistered: false,
            promoCode: 'SPORT10',
        )->toArray();

        self::assertSame(1148, $result['lines'][0]['lineTotal']);
        self::assertSame('SPORT10', $result['meta']['promoCode']);
    }

    /**
     * Промо с мин. суммой: база ниже порога → PromoException.
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testPromoMinOrderFailsOnBase
     */
    public function testPromoMinOrderFailsOnBase(): void
    {
        $this->expectException(PromoException::class);

        $this->calculator->calculate(
            items: [['productId' => 201, 'qty' => 1]],
            isRegistered: false,
            promoCode: 'BIG5',
        );
    }

    /**
     * Неизвестный промокод → PromoException.
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testUnknownPromoFails
     */
    public function testUnknownPromoFails(): void
    {
        $this->expectException(PromoException::class);

        $this->calculator->calculate(
            items: [['productId' => 201, 'qty' => 1]],
            isRegistered: false,
            promoCode: 'NOPE',
        );
    }

    /**
     * Неизвестный товар → InvalidCartException.
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testUnknownProductFails
     */
    public function testUnknownProductFails(): void
    {
        $this->expectException(InvalidCartException::class);

        $this->calculator->calculate(
            items: [['productId' => 999, 'qty' => 1]],
            isRegistered: false,
        );
    }

    /**
     * Экспресс платный даже при большой сумме; платежи сходятся (§10, §16).
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testExpressAndPaymentsBalance
     */
    public function testExpressAndPaymentsBalance(): void
    {
        // 101×2 + 201×2: база большая
        $result = $this->calculator->calculate(
            items: [
                ['productId' => 101, 'qty' => 2],
                ['productId' => 201, 'qty' => 2],
            ],
            isRegistered: true,
            promoCode: null,
            deliveryType: DeliveryCalculator::TYPE_EXPRESS,
        )->toArray();

        self::assertSame(DeliveryCalculator::EXPRESS_COST, $result['totals']['delivery']);
        $paymentsSum = $result['payments'][0]['amount'] + $result['payments'][1]['amount'];
        self::assertSame($result['totals']['grandTotal'], $paymentsSum);
    }

    /**
     * Подарок при сумме после скидок ≥ порога (§8, §11).
     *
     * Запуск: ./vendor/bin/codecept run Unit services/CartCalculatorTest:testGiftWhenOverThreshold
     */
    public function testGiftWhenOverThreshold(): void
    {
        $result = $this->calculator->calculate(
            items: [
                ['productId' => 101, 'qty' => 3],
                ['productId' => 201, 'qty' => 2],
            ],
            isRegistered: false,
            deliveryType: DeliveryCalculator::TYPE_STANDARD,
        )->toArray();

        self::assertGreaterThanOrEqual(
            DeliveryCalculator::GIFT_FROM,
            $result['totals']['itemsAfterDiscounts'],
        );
        self::assertSame(DeliveryCalculator::GIFT_PRODUCT_ID, $result['giftProductId']);
        // подарок не в grandTotal
        self::assertSame(
            $result['totals']['itemsAfterDiscounts'] + $result['totals']['delivery'],
            $result['totals']['grandTotal'],
        );
    }
}
