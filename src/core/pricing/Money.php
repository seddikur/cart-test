<?php

declare(strict_types=1);

namespace app\core\pricing;

use InvalidArgumentException;

/**
 * Сумма в целых рублях Без float.
 */
final class Money
{
    public function __construct(
        private readonly int $amount,
    ) {
        if ($this->amount < 0) {
            throw new InvalidArgumentException('Сумма Money должна быть >= 0.');
        }
    }

    /** Сумма в рублях. */
    public function amount(): int
    {
        return $this->amount;
    }

    /** Сложение двух сумм. */
    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    /** Вычитание; результат не может быть отрицательным. */
    public function subtract(self $other): self
    {
        return new self($this->amount - $other->amount);
    }

    /** Умножение на количество единиц товара. */
    public function multiply(int $quantity): self
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Количество должно быть >= 1.');
        }

        return new self($this->amount * $quantity);
    }
}
