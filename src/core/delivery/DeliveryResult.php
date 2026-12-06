<?php

declare(strict_types=1);

namespace app\core\delivery;

use app\core\pricing\Money;

/**
 * Результат расчёта доставки и подарка (подарок не в сумме заказа, §11).
 */
final class DeliveryResult
{
    public function __construct(
        private readonly Money $cost,
        private readonly ?int $giftProductId,
    ) {
    }

    /** Стоимость доставки в рублях. */
    public function cost(): Money
    {
        return $this->cost;
    }

    /** Id подарка или null, если порог не достигнут. */
    public function giftProductId(): ?int
    {
        return $this->giftProductId;
    }

    /** Есть ли подарок. */
    public function hasGift(): bool
    {
        return $this->giftProductId !== null;
    }
}
