<?php

declare(strict_types=1);

namespace app\tests\Unit\core\catalog;

use app\core\catalog\Category;
use app\core\catalog\CategoryTree;
use app\core\catalog\Product;
use app\core\pricing\Money;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Unit-тесты CategoryTree: max акция, вложенность, скрытые (DECISIONS §1–3).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest
 */
final class CategoryTreeTest extends Unit
{
    /**
     * Акция родителя действует на товар во вложенной категории (§3).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testParentSaleAppliesToNestedCategory
     */
    public function testParentSaleAppliesToNestedCategory(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, false, 20, '2026-01-01', '2026-12-31'),
                $this->category(2, 1, false),
            ],
            [new Product(101, new Money(1000), 1, [2])],
        );

        self::assertSame(20, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Из нескольких активных акций берётся максимальная (§2).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testTakesMaximumAmongActiveSales
     */
    public function testTakesMaximumAmongActiveSales(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, false, 10, '2026-01-01', '2026-12-31'),
                $this->category(2, null, false, 25, '2026-01-01', '2026-12-31'),
            ],
            [new Product(101, new Money(1000), 1, [1, 2])],
        );

        self::assertSame(25, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Скрытая категория: её акция не действует (§3).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testHiddenCategorySaleDoesNotApply
     */
    public function testHiddenCategorySaleDoesNotApply(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, true, 30, '2026-01-01', '2026-12-31'),
            ],
            [new Product(101, new Money(1000), 1, [1])],
        );

        self::assertSame(0, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Скрытая категория: её акция не действует на вложенные (§3).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testHiddenParentSaleDoesNotApplyToChildren
     */
    public function testHiddenParentSaleDoesNotApplyToChildren(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, true, 30, '2026-01-01', '2026-12-31'),
                $this->category(2, 1, false),
            ],
            [new Product(101, new Money(1000), 1, [2])],
        );

        self::assertSame(0, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Своя акция дочерней категории работает, даже если родитель скрыт.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testChildOwnSaleWorksWhenParentHidden
     */
    public function testChildOwnSaleWorksWhenParentHidden(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, true, 30, '2026-01-01', '2026-12-31'),
                $this->category(2, 1, false, 15, '2026-01-01', '2026-12-31'),
            ],
            [new Product(101, new Money(1000), 1, [2])],
        );

        self::assertSame(15, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Истёкшая акция не учитывается (§18).
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testExpiredSaleIgnored
     */
    public function testExpiredSaleIgnored(): void
    {
        $tree = new CategoryTree(
            [
                $this->category(1, null, false, 40, '2025-01-01', '2025-12-31'),
            ],
            [new Product(101, new Money(1000), 1, [1])],
        );

        self::assertSame(0, $tree->maxSalePercentForProduct(101, $this->moscowDay('2026-06-01')));
    }

    /**
     * Неизвестный товар — ошибка.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testUnknownProductFails
     */
    public function testUnknownProductFails(): void
    {
        $tree = new CategoryTree(
            [$this->category(1, null, false)],
            [new Product(101, new Money(1000), 1, [1])],
        );

        $this->expectException(InvalidArgumentException::class);
        $tree->maxSalePercentForProduct(999, $this->moscowDay('2026-06-01'));
    }

    /**
     * Товар с неизвестной категорией — ошибка при сборке дерева.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/CategoryTreeTest:testUnknownCategoryOnProductFails
     */
    public function testUnknownCategoryOnProductFails(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CategoryTree(
            [$this->category(1, null, false)],
            [new Product(101, new Money(1000), 1, [99])],
        );
    }

    private function moscowDay(string $ymd): DateTimeImmutable
    {
        return new DateTimeImmutable($ymd . ' 12:00:00', new DateTimeZone('Europe/Moscow'));
    }

    private function category(
        int $id,
        ?int $parentId,
        bool $hidden,
        ?int $salePercent = null,
        ?string $from = null,
        ?string $to = null,
    ): Category {
        return new Category(
            $id,
            $parentId,
            $hidden,
            $salePercent,
            $from !== null ? $this->moscowDay($from) : null,
            $to !== null ? $this->moscowDay($to) : null,
        );
    }
}
