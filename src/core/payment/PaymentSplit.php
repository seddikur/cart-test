<?php

declare(strict_types=1);

namespace app\core\payment;

use app\core\pricing\Money;

/**
 * Два платежа по юрлицам (DECISIONS §14–16).
 */
final class PaymentSplit
{
    public function __construct(
        private readonly Money $first,
        private readonly Money $second,
    ) {
    }

    /** Платёж юрлица 1. */
    public function first(): Money
    {
        return $this->first;
    }

    /** Платёж юрлица 2 (сюда уходит остаток округления доставки). */
    public function second(): Money
    {
        return $this->second;
    }

    /**
     * Суммы платежей для ответа API.
     *
     * @return list<array{legalEntityId: int, amount: int}>
     */
    public function toArray(): array
    {
        return [
            ['legalEntityId' => PaymentSplitter::ENTITY_FIRST, 'amount' => $this->first->amount()],
            ['legalEntityId' => PaymentSplitter::ENTITY_SECOND, 'amount' => $this->second->amount()],
        ];
    }
}
