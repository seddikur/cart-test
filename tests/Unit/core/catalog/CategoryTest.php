<?php

declare(strict_types=1);

namespace app\tests\Unit\core\catalog;

use app\core\catalog\Category;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Unit-тесты Category: даты акций MSK, границы включительны (DECISIONS §17–18).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/catalog/CategoryTest
 */
final class CategoryTest extends Unit
{
    /**
     * Акция активна в день начала (включительно).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testSaleActiveOnStartDateInclusive
     */
    public function testSaleActiveOnStartDateInclusive(): void
    {
        $category = $this->categoryWithSale(10, '2026-03-01', '2026-03-31');

        self::assertTrue($category->isSaleActiveOn($this->moscowDay('2026-03-01')));
    }

    /**
     * Акция активна в день окончания (включительно).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testSaleActiveOnEndDateInclusive
     */
    public function testSaleActiveOnEndDateInclusive(): void
    {
        $category = $this->categoryWithSale(10, '2026-03-01', '2026-03-31');

        self::assertTrue($category->isSaleActiveOn($this->moscowDay('2026-03-31')));
    }

    /**
     * Вне периода акция неактивна.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testSaleInactiveOutsidePeriod
     */
    public function testSaleInactiveOutsidePeriod(): void
    {
        $category = $this->categoryWithSale(10, '2026-03-01', '2026-03-31');

        self::assertFalse($category->isSaleActiveOn($this->moscowDay('2026-04-01')));
    }

    /**
     * Дата считается по Europe/Moscow (§17).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testSaleUsesMoscowTimezone
     */
    public function testSaleUsesMoscowTimezone(): void
    {
        // 2026-03-01 00:30 MSK = 2026-02-28 21:30 UTC — ещё «вчера» по UTC, но «сегодня» по MSK
        $category = $this->categoryWithSale(15, '2026-03-01', '2026-03-01');
        $utcAlmostMoscowMidnight = new DateTimeImmutable('2026-02-28 21:30:00', new DateTimeZone('UTC'));

        self::assertTrue($category->isSaleActiveOn($utcAlmostMoscowMidnight));
    }

    /**
     * Без процента акции — неактивна.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testNoSaleWithoutPercent
     */
    public function testNoSaleWithoutPercent(): void
    {
        $category = new Category(1, null, false);

        self::assertFalse($category->isSaleActiveOn($this->moscowDay('2026-03-15')));
    }

    /**
     * Нельзя задать процент без дат.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTest:testRejectsSalePercentWithoutDates
     */
    public function testRejectsSalePercentWithoutDates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Category(1, null, false, 10, null, null);
    }

    /** @return DateTimeImmutable дата в Europe/Moscow */
    private function moscowDay(string $ymd): DateTimeImmutable
    {
        return new DateTimeImmutable($ymd . ' 12:00:00', new DateTimeZone('Europe/Moscow'));
    }

    private function categoryWithSale(int $percent, string $from, string $to): Category
    {
        return new Category(
            1,
            null,
            false,
            $percent,
            $this->moscowDay($from),
            $this->moscowDay($to),
        );
    }
}
