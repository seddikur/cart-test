<?php

declare(strict_types=1);

namespace app\core\cart;

use app\core\delivery\DeliveryResult;
use app\core\payment\PaymentSplit;
use app\core\pricing\Money;

/**
 * Итог расчёта корзины для API.
 */
final class CalculationResult
{
    /**
     * @param list<array{
     *     productId: int,
     *     qty: int,
     *     unitPrice: int,
     *     lineBase: int,
     *     lineDiscountPercent: int,
     *     lineTotal: int,
     *     legalEntityId: int
     * }> $lines
     */
    public function __construct(
        private readonly array $lines,
        private readonly Money $itemsBase,
        private readonly Money $itemsAfterDiscounts,
        private readonly DeliveryResult $delivery,
        private readonly PaymentSplit $payments,
        private readonly ?string $appliedPromoCode,
        private readonly bool $isRegistered,
    ) {
    }

    /** Массив ответа API. */
    public function toArray(): array
    {
        $deliveryCost = $this->delivery->cost()->amount();
        $items = $this->itemsAfterDiscounts->amount();

        return [
            'lines' => $this->lines,
            'totals' => [
                'itemsBase' => $this->itemsBase->amount(),
                'itemsAfterDiscounts' => $items,
                'delivery' => $deliveryCost,
                'grandTotal' => $items + $deliveryCost,
            ],
            'giftProductId' => $this->delivery->giftProductId(),
            'payments' => $this->payments->toArray(),
            'meta' => [
                'isRegistered' => $this->isRegistered,
                'promoCode' => $this->appliedPromoCode,
            ],
        ];
    }
}
