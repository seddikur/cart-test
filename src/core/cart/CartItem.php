<?php

declare(strict_types=1);

namespace app\core\cart;

/**
 * Позиция корзины: товар + количество. Валидирует вход (HTTP-тело / сырой массив).
 */
final class CartItem
{
    public function __construct(
        private readonly int $productId,
        private readonly int $qty,
    ) {
        if ($this->productId < 1) {
            throw InvalidCartException::invalidProductId();
        }
        if ($this->qty < 1) {
            throw InvalidCartException::invalidQty($this->productId);
        }
    }

    /** Id товара. */
    public function productId(): int
    {
        return $this->productId;
    }

    /** Количество. */
    public function qty(): int
    {
        return $this->qty;
    }

    /**
     * Собирает позиции из сырого массива запроса.
     * Ожидает элементы вида ['productId' => int, 'qty' => int].
     *
     * @param list<array<string, mixed>> $items
     * @return list<self>
     *
     * @throws InvalidCartException
     */
    public static function listFromPayload(array $items): array
    {
        if ($items === []) {
            throw InvalidCartException::emptyCart();
        }

        $result = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                throw InvalidCartException::invalidProductId();
            }
            $result[] = self::fromPayloadRow($row);
        }

        return $result;
    }

    /**
     * Одна строка из payload.
     *
     * @param array<string, mixed> $row
     *
     * @throws InvalidCartException
     */
    public static function fromPayloadRow(array $row): self
    {
        $productId = $row['productId'] ?? null;
        $qty = $row['qty'] ?? null;

        if (!is_int($productId) && !(is_string($productId) && ctype_digit($productId))) {
            throw InvalidCartException::invalidProductId();
        }

        $productId = (int) $productId;

        if (!is_int($qty) && !(is_string($qty) && ctype_digit($qty))) {
            throw InvalidCartException::invalidQty($productId > 0 ? $productId : 0);
        }

        return new self($productId, (int) $qty);
    }
}
