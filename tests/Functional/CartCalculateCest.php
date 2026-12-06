<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\tests\Support\FunctionalTester;

/**
 * Functional API: POST api/cart/calculate
 *
 * Запуск всего класса:
 * ./vendor/bin/codecept run Functional CartCalculateCest
 */
final class CartCalculateCest
{
    /**
     * Успешный расчёт (happy path).
     *
     * Запуск: ./vendor/bin/codecept run Functional CartCalculateCest:calculateHappyPath
     */
    public function calculateHappyPath(FunctionalTester $I): void
    {
        $data = $this->postCalculate($I, [
            'items' => [['productId' => 201, 'qty' => 1]],
            'isRegistered' => false,
            'deliveryType' => 'standard',
        ]);

        $I->seeResponseCodeIs(200);
        $I->assertSame(1500, $data['totals']['itemsBase']);
        $I->assertSame(1275, $data['totals']['itemsAfterDiscounts']);
    }

    /**
     * Невалидный промокод → 422.
     *
     * Запуск: ./vendor/bin/codecept run Functional CartCalculateCest:calculateInvalidPromoReturns422
     */
    public function calculateInvalidPromoReturns422(FunctionalTester $I): void
    {
        $data = $this->postCalculate($I, [
            'items' => [['productId' => 201, 'qty' => 1]],
            'promoCode' => 'NOPE',
        ]);

        $I->seeResponseCodeIs(422);
        $I->assertSame('Промокод «NOPE» не найден.', $data['error']);
    }

    /**
     * Пустая корзина → 400.
     *
     * Запуск: ./vendor/bin/codecept run Functional CartCalculateCest:calculateEmptyCartReturns400
     */
    public function calculateEmptyCartReturns400(FunctionalTester $I): void
    {
        $data = $this->postCalculate($I, [
            'items' => [],
        ]);

        $I->seeResponseCodeIs(400);
        $I->assertSame('Корзина пуста.', $data['error']);
    }

    /**
     * Неизвестный товар → 400.
     *
     * Запуск: ./vendor/bin/codecept run Functional CartCalculateCest:calculateUnknownProductReturns400
     */
    public function calculateUnknownProductReturns400(FunctionalTester $I): void
    {
        $data = $this->postCalculate($I, [
            'items' => [['productId' => 999, 'qty' => 1]],
        ]);

        $I->seeResponseCodeIs(400);
        $I->assertSame('Товар 999 не найден в каталоге.', $data['error']);
    }

    /**
     * POST на /api/cart/calculate (form/ajax params → getBodyParams).
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function postCalculate(FunctionalTester $I, array $body): array
    {
        $I->sendAjaxPostRequest('/api/cart/calculate', $body);

        $raw = $I->grabPageSource();
        $decoded = json_decode($raw, true);
        $I->assertIsArray($decoded, 'Ответ должен быть JSON: ' . $raw);

        return $decoded;
    }
}
