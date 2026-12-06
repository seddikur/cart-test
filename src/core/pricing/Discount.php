<?php

declare(strict_types=1);

namespace app\core\pricing;

use InvalidArgumentException;

/**
 * Процентная скидка со округлением вниз в пользу магазина (DECISIONS §13).
 */
final class Discount
{
    /**
     * Размер скидки в рублях: floor(base * percent / 100), в пользу магазина.
     */
    public static function amount(Money $base, int $percent): Money
    {
        self::assertPercent($percent);

        return new Money(intdiv($base->amount() * $percent, 100));
    }

    /** Цена после применения процентной скидки. */
    public static function apply(Money $base, int $percent): Money
    {
        return $base->subtract(self::amount($base, $percent));
    }

    /** Проверяет, что процент в диапазоне 0…100. */
    private static function assertPercent(int $percent): void
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Discount percent must be between 0 and 100.');
        }
    }
}
