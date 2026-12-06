<?php

declare(strict_types=1);

namespace app\core\payment;

use app\core\pricing\Money;
use InvalidArgumentException;

/**
 * Делит оплату на два юрлица: товары + пропорциональная доставка (DECISIONS §14–16).
 */
final class PaymentSplitter
{
    public const ENTITY_FIRST = 1;
    public const ENTITY_SECOND = 2;

    /**
     * @param array<int, int> $goodsByEntity id юрлица → сумма товаров после скидок (₽)
     * @param Money $delivery стоимость доставки
     */
    public function split(array $goodsByEntity, Money $delivery): PaymentSplit
    {
        foreach (array_keys($goodsByEntity) as $entityId) {
            if ($entityId !== self::ENTITY_FIRST && $entityId !== self::ENTITY_SECOND) {
                throw new InvalidArgumentException("Неизвестное юрлицо: {$entityId}.");
            }
            if ($goodsByEntity[$entityId] < 0) {
                throw new InvalidArgumentException('Сумма товаров юрлица не может быть отрицательной.');
            }
        }

        $g1 = $goodsByEntity[self::ENTITY_FIRST] ?? 0;
        $g2 = $goodsByEntity[self::ENTITY_SECOND] ?? 0;
        $goodsTotal = $g1 + $g2;
        $deliveryAmount = $delivery->amount();

        [$d1, $d2] = $this->splitDelivery($g1, $g2, $goodsTotal, $deliveryAmount);

        return new PaymentSplit(
            new Money($g1 + $d1),
            new Money($g2 + $d2),
        );
    }

    /**
     * Доставка пропорционально долям товаров; остаток floor — во второй платёж (§15–16).
     *
     * @return array{0: int, 1: int} [доля юрлица 1, доля юрлица 2]
     */
    private function splitDelivery(int $g1, int $g2, int $goodsTotal, int $deliveryAmount): array
    {
        if ($deliveryAmount === 0) {
            return [0, 0];
        }

        if ($goodsTotal === 0) {
            // товаров нет — вся доставка на второе юрлицо (§16)
            return [0, $deliveryAmount];
        }

        $d1 = intdiv($deliveryAmount * $g1, $goodsTotal);
        $d2 = $deliveryAmount - $d1;

        return [$d1, $d2];
    }
}
