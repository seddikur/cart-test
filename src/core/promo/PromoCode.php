<?php

declare(strict_types=1);

namespace app\core\promo;

use app\core\pricing\Discount;
use app\core\pricing\Money;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Промокод: процент, срок (MSK), мин. сумма по базе до скидок (DECISIONS §4–7, §17–18).
 */
final class PromoCode
{
    private const TIMEZONE = 'Europe/Moscow';

    public function __construct(
        private readonly string $code,
        private readonly int $percent,
        private readonly DateTimeImmutable $validFrom,
        private readonly DateTimeImmutable $validTo,
        private readonly ?Money $minOrderAmount = null,
    ) {
        if ($this->code === '') {
            throw new InvalidArgumentException('Код промокода не может быть пустым.');
        }
        if ($this->percent < 1 || $this->percent > 100) {
            throw new InvalidArgumentException('Процент промокода должен быть от 1 до 100.');
        }
    }

    /** Строковый код (например SUMMER10). */
    public function code(): string
    {
        return $this->code;
    }

    /** Процент скидки промокода. */
    public function percent(): int
    {
        return $this->percent;
    }

    /** Минимальная базовая сумма заказа или null, если порога нет. */
    public function minOrderAmount(): ?Money
    {
        return $this->minOrderAmount;
    }

    /**
     * Срок действия по Europe/Moscow, границы дат включительны (§5, §17–18).
     */
    public function isActiveOn(DateTimeImmutable $now): bool
    {
        $moscow = new DateTimeZone(self::TIMEZONE);
        $today = $now->setTimezone($moscow)->format('Y-m-d');
        $from = $this->validFrom->setTimezone($moscow)->format('Y-m-d');
        $to = $this->validTo->setTimezone($moscow)->format('Y-m-d');

        return $from <= $today && $today <= $to;
    }

    /**
     * Проверяет срок и мин. сумму по базовой корзине (§5–7).
     * $baseCartTotal — сумма до скидок покупателя/акции/промо (§6).
     *
     * @throws PromoException
     */
    public function assertApplicable(Money $baseCartTotal, DateTimeImmutable $now): void
    {
        if (!$this->isActiveOn($now)) {
            throw PromoException::notActive($this->code);
        }

        if ($this->minOrderAmount !== null
            && $baseCartTotal->amount() < $this->minOrderAmount->amount()
        ) {
            throw PromoException::minOrderNotReached($this->code, $this->minOrderAmount->amount());
        }
    }

    /**
     * Применяет промокод к уже уценённой сумме строки/корзины (§4), floor через Discount (§13).
     */
    public function applyTo(Money $amountAfterLineDiscounts): Money
    {
        return Discount::apply($amountAfterLineDiscounts, $this->percent);
    }
}
