<?php

declare(strict_types=1);

namespace app\core\promo;

/**
 * Ошибка промокода (DECISIONS §7) → на API станет HTTP 422.
 */
final class PromoException extends \RuntimeException
{
    /** Промокод не найден. */
    public static function notFound(string $code): self
    {
        return new self("Промокод «{$code}» не найден.");
    }

    /** Промокод вне срока действия. */
    public static function notActive(string $code): self
    {
        return new self("Промокод «{$code}» не действует на текущую дату.");
    }

    /** Базовая сумма корзины ниже порога промокода. */
    public static function minOrderNotReached(string $code, int $minAmount): self
    {
        return new self("Промокод «{$code}» требует сумму заказа от {$minAmount} ₽ (до скидок).");
    }
}
