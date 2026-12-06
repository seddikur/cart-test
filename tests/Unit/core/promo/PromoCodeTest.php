<?php

declare(strict_types=1);

namespace app\tests\Unit\core\promo;

use app\core\pricing\Money;
use app\core\promo\PromoCode;
use app\core\promo\PromoException;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Unit-тесты PromoCode: срок MSK, мин. сумма по базе, применение % (DECISIONS §4–7, §17–18).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest
 */
final class PromoCodeTest extends Unit
{
    /**
     * Активен в день начала (включительно).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testActiveOnStartDateInclusive
     */
    public function testActiveOnStartDateInclusive(): void
    {
        $promo = $this->promo('SALE', 10, '2026-03-01', '2026-03-31');

        self::assertTrue($promo->isActiveOn($this->moscowDay('2026-03-01')));
    }

    /**
     * Активен в день окончания (включительно).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testActiveOnEndDateInclusive
     */
    public function testActiveOnEndDateInclusive(): void
    {
        $promo = $this->promo('SALE', 10, '2026-03-01', '2026-03-31');

        self::assertTrue($promo->isActiveOn($this->moscowDay('2026-03-31')));
    }

    /**
     * Вне срока — неактивен (§5).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testInactiveOutsidePeriod
     */
    public function testInactiveOutsidePeriod(): void
    {
        $promo = $this->promo('SALE', 10, '2026-03-01', '2026-03-31');

        self::assertFalse($promo->isActiveOn($this->moscowDay('2026-04-01')));
    }

    /**
     * Срок считается по Europe/Moscow (§5, §17).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testUsesMoscowTimezone
     */
    public function testUsesMoscowTimezone(): void
    {
        $promo = $this->promo('SALE', 10, '2026-03-01', '2026-03-01');
        $utc = new DateTimeImmutable('2026-02-28 21:30:00', new DateTimeZone('UTC'));

        self::assertTrue($promo->isActiveOn($utc));
    }

    /**
     * Истёкший промокод → PromoException (§7).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testAssertFailsWhenExpired
     */
    public function testAssertFailsWhenExpired(): void
    {
        $promo = $this->promo('OLD', 10, '2025-01-01', '2025-12-31');

        $this->expectException(PromoException::class);
        $promo->assertApplicable(new Money(10_000), $this->moscowDay('2026-06-01'));
    }

    /**
     * База ниже порога → PromoException; порог по сумме до скидок (§6–7).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testAssertFailsWhenBaseBelowMin
     */
    public function testAssertFailsWhenBaseBelowMin(): void
    {
        $promo = $this->promo('BIG', 10, '2026-01-01', '2026-12-31', new Money(5000));

        $this->expectException(PromoException::class);
        $promo->assertApplicable(new Money(4999), $this->moscowDay('2026-06-01'));
    }

    /**
     * База ровно на пороге — ок (§6).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testAssertPassesWhenBaseEqualsMin
     */
    public function testAssertPassesWhenBaseEqualsMin(): void
    {
        $promo = $this->promo('BIG', 10, '2026-01-01', '2026-12-31', new Money(5000));

        $promo->assertApplicable(new Money(5000), $this->moscowDay('2026-06-01'));
        self::assertTrue(true);
    }

    /**
     * Применение к уже уценённой сумме: floor (§4, §13).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testApplyToUsesFloor
     */
    public function testApplyToUsesFloor(): void
    {
        $promo = $this->promo('SALE', 5, '2026-01-01', '2026-12-31');

        // 199 × 5% → 9, цена 190
        self::assertSame(190, $promo->applyTo(new Money(199))->amount());
    }

    /**
     * Пустой код запрещён.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testRejectsEmptyCode
     */
    public function testRejectsEmptyCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PromoCode('', 10, $this->moscowDay('2026-01-01'), $this->moscowDay('2026-12-31'));
    }

    /**
     * Невалидный процент запрещён.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoCodeTest:testRejectsInvalidPercent
     */
    public function testRejectsInvalidPercent(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PromoCode('X', 0, $this->moscowDay('2026-01-01'), $this->moscowDay('2026-12-31'));
    }

    private function moscowDay(string $ymd): DateTimeImmutable
    {
        return new DateTimeImmutable($ymd . ' 12:00:00', new DateTimeZone('Europe/Moscow'));
    }

    private function promo(
        string $code,
        int $percent,
        string $from,
        string $to,
        ?Money $minOrder = null,
    ): PromoCode {
        return new PromoCode(
            $code,
            $percent,
            $this->moscowDay($from),
            $this->moscowDay($to),
            $minOrder,
        );
    }
}
