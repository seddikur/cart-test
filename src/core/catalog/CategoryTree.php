<?php

declare(strict_types=1);

namespace app\core\catalog;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Дерево категорий и товары: максимальная активная акция для товара 
 */
final class CategoryTree
{
    /** @var array<int, Category> */
    private array $categoriesById = [];

    /** @var array<int, Product> */
    private array $productsById = [];

    /**
     * @param list<Category> $categories
     * @param list<Product> $products
     */
    public function __construct(array $categories, array $products)
    {
        foreach ($categories as $category) {
            $this->categoriesById[$category->id()] = $category;
        }
        foreach ($products as $product) {
            $this->productsById[$product->id()] = $product;
            foreach ($product->categoryIds() as $categoryId) {
                if (!isset($this->categoriesById[$categoryId])) {
                    throw new InvalidArgumentException("Неизвестная категория {$categoryId} у товара {$product->id()}.");
                }
            }
        }
        foreach ($this->categoriesById as $category) {
            $parentId = $category->parentId();
            if ($parentId !== null && !isset($this->categoriesById[$parentId])) {
                throw new InvalidArgumentException("Неизвестный родитель {$parentId} у категории {$category->id()}.");
            }
        }
    }

    /** Товар по id. */
    public function product(int $productId): Product
    {
        if (!isset($this->productsById[$productId])) {
            throw new InvalidArgumentException("Товар {$productId} не найден.");
        }

        return $this->productsById[$productId];
    }

    /**
     * Максимальный процент активной акции среди категорий товара и предков (§2–3).
     * Скрытая категория: её акция не действует на неё и на вложенные.
     * Скидка зарегистрированного покупателя здесь не учитывается (§1 — снаружи).
     */
    public function maxSalePercentForProduct(int $productId, DateTimeImmutable $now): int
    {
        $product = $this->product($productId);
        $max = 0;

        foreach ($product->categoryIds() as $categoryId) {
            foreach ($this->ancestorChain($categoryId) as $category) {
                if ($category->isHidden()) {
                    continue;
                }
                if (!$category->isSaleActiveOn($now)) {
                    continue;
                }
                $percent = $category->salePercent();
                if ($percent !== null && $percent > $max) {
                    $max = $percent;
                }
            }
        }

        return $max;
    }

    /**
     * Цепочка от категории до корня: [сама, родитель, …, корень].
     *
     * @return list<Category>
     */
    private function ancestorChain(int $categoryId): array
    {
        $chain = [];
        $currentId = $categoryId;
        $guard = 0;

        while ($currentId !== null) {
            if (++$guard > 100) {
                throw new InvalidArgumentException('Похоже, в иерархии категорий есть цикл.');
            }
            if (!isset($this->categoriesById[$currentId])) {
                throw new InvalidArgumentException("Категория {$currentId} не найдена.");
            }
            $category = $this->categoriesById[$currentId];
            $chain[] = $category;
            $currentId = $category->parentId();
        }

        return $chain;
    }
}
