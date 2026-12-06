<?php

declare(strict_types=1);

namespace app\tests\Unit\core\catalog;

use app\core\catalog\Product;
use app\core\pricing\Money;
use Codeception\Test\Unit;
use InvalidArgumentException;

/**
 * Unit-тесты Product: цена, юрлицо, категории.
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/catalog/ProductTest
 */
final class ProductTest extends Unit
{
    /**
     * Товар хранит цену, юрлицо и список категорий.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/ProductTest:testStoresPriceLegalEntityAndCategories
     */
    public function testStoresPriceLegalEntityAndCategories(): void
    {
        $product = new Product(101, new Money(1990), 1, [10, 20]);

        self::assertSame(101, $product->id());
        self::assertSame(1990, $product->price()->amount());
        self::assertSame(1, $product->legalEntityId());
        self::assertSame([10, 20], $product->categoryIds());
    }

    /**
     * Товар обязан лежать хотя бы в одной категории.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/ProductTest:testRejectsEmptyCategories
     */
    public function testRejectsEmptyCategories(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Product(101, new Money(100), 1, []);
    }

    /**
     * Id товара должен быть положительным.
     *
     * Запуск: ./vendor/bin/codecept run Unit core/catalog/ProductTest:testRejectsInvalidProductId
     */
    public function testRejectsInvalidProductId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Product(0, new Money(100), 1, [1]);
    }
}
