<?php

declare(strict_types=1);

namespace app\core\catalog;

use app\core\pricing\Money;
use InvalidArgumentException;

/**
 * Товар каталога: цена, юрлицо, список категорий.
 */
final class Product
{
    /**
     * @param list<int> $categoryIds категории, в которых лежит товар
     */
    public function __construct(
        private readonly int $id,
        private readonly Money $price,
        private readonly int $legalEntityId,
        private readonly array $categoryIds,
    ) {
        if ($this->id < 1) {
            throw new InvalidArgumentException('Id товара должен быть >= 1.');
        }
        if ($this->legalEntityId < 1) {
            throw new InvalidArgumentException('Id юрлица должен быть >= 1.');
        }
        if ($this->categoryIds === []) {
            throw new InvalidArgumentException('Товар должен принадлежать хотя бы одной категории.');
        }
        foreach ($this->categoryIds as $categoryId) {
            if (!is_int($categoryId) || $categoryId < 1) {
                throw new InvalidArgumentException('Id категорий должны быть положительными целыми.');
            }
        }
    }

    /** Идентификатор товара. */
    public function id(): int
    {
        return $this->id;
    }

    /** Цена за единицу в рублях. */
    public function price(): Money
    {
        return $this->price;
    }

    /** Юрлицо продавца (для разбиения платежей). */
    public function legalEntityId(): int
    {
        return $this->legalEntityId;
    }

    /**
     * Категории товара.
     *
     * @return list<int>
     */
    public function categoryIds(): array
    {
        return $this->categoryIds;
    }
}
