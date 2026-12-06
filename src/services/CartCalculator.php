<?php

declare(strict_types=1);

namespace app\services;

use app\core\cart\CalculationResult;
use app\core\cart\CartItem;
use app\core\cart\InvalidCartException;
use app\core\delivery\DeliveryCalculator;
use app\core\payment\PaymentSplitter;
use app\core\pricing\Discount;
use app\core\pricing\Money;
use app\core\promo\PromoCode;
use app\core\promo\PromoException;
use app\repositories\JsonCatalogRepository;
use DateTimeImmutable;

/**
 * Оркестратор расчёта корзины: склеивает core-классы по DECISIONS.
 */
final class CartCalculator
{
    /** Скидка зарегистрированного покупателя, % (§1). */
    public const REGISTERED_PERCENT = 5;

    public function __construct(
        private readonly JsonCatalogRepository $catalog,
        private readonly DateTimeImmutable $now,
        private readonly DeliveryCalculator $deliveryCalculator = new DeliveryCalculator(),
        private readonly PaymentSplitter $paymentSplitter = new PaymentSplitter(),
    ) {
    }

    /**
     * Полный расчёт корзины.
     *
     * @param list<array<string, mixed>> $items
     * @param string|null $promoCode
     *
     * @throws InvalidCartException
     * @throws PromoException
     */
    public function calculate(
        array $items,
        bool $isRegistered,
        ?string $promoCode = null,
        string $deliveryType = DeliveryCalculator::TYPE_STANDARD,
    ): CalculationResult {
        $cartItems = CartItem::listFromPayload($items);
        $tree = $this->catalog->categoryTree();

        $lines = [];
        $itemsBase = new Money(0);
        $sumAfterLineDiscounts = new Money(0);

        foreach ($cartItems as $cartItem) {
            try {
                $product = $tree->product($cartItem->productId());
            } catch (\InvalidArgumentException) {
                throw InvalidCartException::productNotFound($cartItem->productId());
            }

            $lineBase = $product->price()->multiply($cartItem->qty());
            $categoryPercent = $tree->maxSalePercentForProduct($product->id(), $this->now);
            $registeredPercent = $isRegistered ? self::REGISTERED_PERCENT : 0;
            // §1: max(зарегистрированный, акция категории), не сумма
            $linePercent = max($categoryPercent, $registeredPercent);
            $lineAfterCategory = Discount::apply($lineBase, $linePercent);

            $lines[] = [
                'productId' => $product->id(),
                'qty' => $cartItem->qty(),
                'unitPrice' => $product->price()->amount(),
                'lineBase' => $lineBase->amount(),
                'lineDiscountPercent' => $linePercent,
                'lineTotalBeforePromo' => $lineAfterCategory->amount(),
                'legalEntityId' => $product->legalEntityId(),
                '_moneyAfterLine' => $lineAfterCategory,
            ];

            $itemsBase = $itemsBase->add($lineBase);
            $sumAfterLineDiscounts = $sumAfterLineDiscounts->add($lineAfterCategory);
        }

        $promo = $this->resolvePromo($promoCode, $itemsBase);

        $itemsAfterAll = new Money(0);
        $goodsByEntity = [];
        $resultLines = [];

        foreach ($lines as $line) {
            /** @var Money $afterLine */
            $afterLine = $line['_moneyAfterLine'];
            $afterPromo = $promo !== null
                ? $promo->applyTo($afterLine)
                : $afterLine;

            $entityId = $line['legalEntityId'];
            $goodsByEntity[$entityId] = ($goodsByEntity[$entityId] ?? 0) + $afterPromo->amount();
            $itemsAfterAll = $itemsAfterAll->add($afterPromo);

            unset($line['_moneyAfterLine'], $line['lineTotalBeforePromo']);
            $line['lineTotal'] = $afterPromo->amount();
            $resultLines[] = $line;
        }

        $delivery = $this->deliveryCalculator->calculate($itemsAfterAll, $deliveryType);
        $payments = $this->paymentSplitter->split($goodsByEntity, $delivery->cost());

        return new CalculationResult(
            $resultLines,
            $itemsBase,
            $itemsAfterAll,
            $delivery,
            $payments,
            $promo?->code(),
            $isRegistered,
        );
    }

    /**
     * @throws PromoException
     */
    private function resolvePromo(?string $promoCode, Money $baseCartTotal): ?PromoCode
    {
        if ($promoCode === null || $promoCode === '') {
            return null;
        }

        $promo = $this->catalog->findPromo($promoCode);
        if ($promo === null) {
            throw PromoException::notFound($promoCode);
        }

        $promo->assertApplicable($baseCartTotal, $this->now);

        return $promo;
    }
}
