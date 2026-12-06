<?php

declare(strict_types=1);

namespace app\repositories;

use app\core\catalog\Category;
use app\core\catalog\CategoryTree;
use app\core\catalog\Product;
use app\core\pricing\Money;
use app\core\promo\PromoCode;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Читает каталог и промокоды из data/*.json.
 */
final class JsonCatalogRepository
{
    private const TIMEZONE = 'Europe/Moscow';

    private ?CategoryTree $tree = null;

    /** @var array<string, PromoCode>|null */
    private ?array $promosByCode = null;

    public function __construct(
        private readonly string $dataDir,
    ) {
    }

    /** Дерево категорий и товары. */
    public function categoryTree(): CategoryTree
    {
        return $this->tree ??= $this->loadCatalog();
    }

    /** Промокод по коду или null. */
    public function findPromo(string $code): ?PromoCode
    {
        $this->promosByCode ??= $this->loadPromos();

        return $this->promosByCode[mb_strtoupper($code)] ?? null;
    }

    private function loadCatalog(): CategoryTree
    {
        $path = $this->dataDir . DIRECTORY_SEPARATOR . 'catalog.json';
        $data = $this->readJson($path);

        $categories = [];
        foreach ($data['categories'] ?? [] as $row) {
            $categories[] = new Category(
                (int) $row['id'],
                isset($row['parentId']) ? (int) $row['parentId'] : null,
                (bool) ($row['hidden'] ?? false),
                isset($row['salePercent']) ? (int) $row['salePercent'] : null,
                isset($row['saleFrom']) ? $this->day((string) $row['saleFrom']) : null,
                isset($row['saleTo']) ? $this->day((string) $row['saleTo']) : null,
            );
        }

        $products = [];
        foreach ($data['products'] ?? [] as $row) {
            $products[] = new Product(
                (int) $row['id'],
                new Money((int) $row['price']),
                (int) $row['legalEntityId'],
                array_map('intval', $row['categoryIds'] ?? []),
            );
        }

        return new CategoryTree($categories, $products);
    }

    /** @return array<string, PromoCode> */
    private function loadPromos(): array
    {
        $path = $this->dataDir . DIRECTORY_SEPARATOR . 'promos.json';
        $rows = $this->readJson($path);
        $promos = [];

        foreach ($rows as $row) {
            $code = (string) $row['code'];
            $min = $row['minOrderAmount'] ?? null;
            $promo = new PromoCode(
                $code,
                (int) $row['percent'],
                $this->day((string) $row['validFrom']),
                $this->day((string) $row['validTo']),
                $min !== null ? new Money((int) $min) : null,
            );
            $promos[mb_strtoupper($code)] = $promo;
        }

        return $promos;
    }

    /** @return array<mixed> */
    private function readJson(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException("Файл не найден: {$path}");
        }
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Не удалось прочитать: {$path}");
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException("Некорректный JSON: {$path}");
        }

        return $data;
    }

    private function day(string $ymd): DateTimeImmutable
    {
        return new DateTimeImmutable($ymd . ' 00:00:00', new DateTimeZone(self::TIMEZONE));
    }
}
