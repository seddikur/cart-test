<?php

declare(strict_types=1);

namespace app\core\delivery;

use app\core\cart\InvalidCartException;
use app\core\pricing\Money;

/**
 * Доставка и подарок по сумме после всех скидок (DECISIONS §8–11).
 *
 * Пороги и тарифы заданы константами магазина (можно подставить свои).
 */
final class DeliveryCalculator
{
    public const TYPE_STANDARD = 'standard';
    public const TYPE_EXPRESS = 'express';

    /** Обычная доставка, ₽. */
    public const STANDARD_COST = 300;

    /** Экспресс-доставка, ₽. */
    public const EXPRESS_COST = 700;

    /** Бесплатная обычная доставка от суммы после скидок, ₽ (§9). */
    public const FREE_DELIVERY_FROM = 3000;

    /** Подарок от суммы после скидок, ₽ (§8). */
    public const GIFT_FROM = 5000;

    /** Id товара-подарка (не входит в итог, §11). */
    public const GIFT_PRODUCT_ID = 9001;

    /**
     * Считает доставку и подарок.
     *
     * @param Money $totalAfterAllDiscounts сумма товаров после скидок и промо (§8–9)
     * @param string $deliveryType standard|express
     *
     * @throws InvalidCartException
     */
    public function calculate(Money $totalAfterAllDiscounts, string $deliveryType): DeliveryResult
    {
        $sum = $totalAfterAllDiscounts->amount();

        $giftProductId = $sum >= self::GIFT_FROM
            ? self::GIFT_PRODUCT_ID
            : null;

        $cost = match ($deliveryType) {
            self::TYPE_STANDARD => $this->standardCost($sum),
            self::TYPE_EXPRESS => new Money(self::EXPRESS_COST),
            default => throw InvalidCartException::invalidDeliveryType($deliveryType),
        };

        return new DeliveryResult($cost, $giftProductId);
    }

    /** Обычная доставка: 0 ₽ при сумме ≥ порога, иначе тариф (§9–10). */
    private function standardCost(int $sumAfterDiscounts): Money
    {
        if ($sumAfterDiscounts >= self::FREE_DELIVERY_FROM) {
            return new Money(0);
        }

        return new Money(self::STANDARD_COST);
    }
}
