<?php

declare(strict_types=1);

namespace app\core\catalog;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Категория каталога: вложенность, скрытость, акция с датами 
 */
final class Category
{
    private const TIMEZONE = 'Europe/Moscow';

    /**
     * @param int|null $salePercent процент акции или null, если акции нет
     * @param DateTimeImmutable|null $saleFrom начало акции (дата), включительно
     * @param DateTimeImmutable|null $saleTo конец акции (дата), включительно
     */
    public function __construct(
        private readonly int $id,
        private readonly ?int $parentId,
        private readonly bool $hidden,
        private readonly ?int $salePercent = null,
        private readonly ?DateTimeImmutable $saleFrom = null,
        private readonly ?DateTimeImmutable $saleTo = null,
    ) {
        if ($this->id < 1) {
            throw new InvalidArgumentException('Id категории должен быть >= 1.');
        }
        if ($this->salePercent !== null && ($this->salePercent < 1 || $this->salePercent > 100)) {
            throw new InvalidArgumentException('Процент акции должен быть от 1 до 100.');
        }
        if (($this->saleFrom === null) xor ($this->saleTo === null)) {
            throw new InvalidArgumentException('Даты акции должны быть заданы обе или ни одной.');
        }
        if ($this->salePercent !== null && $this->saleFrom === null) {
            throw new InvalidArgumentException('Процент акции требует указания дат.');
        }
    }

    /** Идентификатор категории. */
    public function id(): int
    {
        return $this->id;
    }

    /** Id родителя или null для корня. */
    public function parentId(): ?int
    {
        return $this->parentId;
    }

    /** Скрыта ли категория (акция не действует на неё и вложенные). */
    public function isHidden(): bool
    {
        return $this->hidden;
    }

    /** Процент акции или null. */
    public function salePercent(): ?int
    {
        return $this->salePercent;
    }

    /**
     * Акция активна на дату now по Europe/Moscow, границы включительны (§17–18).
     * Скрытость здесь не учитывается — её проверяет CategoryTree.
     */
    public function isSaleActiveOn(DateTimeImmutable $now): bool
    {
        if ($this->salePercent === null || $this->saleFrom === null || $this->saleTo === null) {
            return false;
        }

        $moscow = new DateTimeZone(self::TIMEZONE);
        $today = $now->setTimezone($moscow)->format('Y-m-d');
        $from = $this->saleFrom->setTimezone($moscow)->format('Y-m-d');
        $to = $this->saleTo->setTimezone($moscow)->format('Y-m-d');

        return $from <= $today && $today <= $to;
    }
}
