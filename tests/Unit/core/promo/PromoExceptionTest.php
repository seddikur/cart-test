<?php

declare(strict_types=1);

namespace app\tests\Unit\core\promo;

use app\core\promo\PromoException;
use Codeception\Test\Unit;

/**
 * Unit-тесты PromoException (DECISIONS §7).
 *
 * Весь класс: ./vendor/bin/codecept run Unit core/promo/PromoExceptionTest
 */
final class PromoExceptionTest extends Unit
{
    /**
     * Фабрика «не найден».
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoExceptionTest:testNotFoundMessage
     */
    public function testNotFoundMessage(): void
    {
        $e = PromoException::notFound('NOPE');

        self::assertStringContainsString('NOPE', $e->getMessage());
        self::assertStringContainsString('не найден', $e->getMessage());
    }

    /**
     * Фабрика «не действует».
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoExceptionTest:testNotActiveMessage
     */
    public function testNotActiveMessage(): void
    {
        $e = PromoException::notActive('OLD');

        self::assertStringContainsString('не действует', $e->getMessage());
    }

    /**
     * Фабрика «не достигнут порог».
     *
     * Запуск: ./vendor/bin/codecept run Unit core/promo/PromoExceptionTest:testMinOrderMessage
     */
    public function testMinOrderMessage(): void
    {
        $e = PromoException::minOrderNotReached('BIG', 5000);

        self::assertStringContainsString('5000', $e->getMessage());
    }
}
