<?php

namespace App\App\Clients\Domain\ValuesObjects;

use App\App\Clients\Domain\Exceptions\InvalidTravelDatesException;

final readonly class TravelPeriodVO
{
    private function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    )
    {
    }

    public static function fromDates(string $startDate, string $endDate, \DateTimeImmutable $today): self
    {
        $start = self::parse($startDate, $today->getTimezone());
        $end = self::parse($endDate, $today->getTimezone());

        if ($start <= $today || $end <= $today) {
            throw new InvalidTravelDatesException('Обе даты поездки должны быть позже сегодняшнего дня.');
        }

        if ($start > $end) {
            throw new InvalidTravelDatesException();
        }

        return new self($start, $end);
    }

    public function days(): int
    {
        return $this->start->diff($this->end)->days + 1;
    }

    private static function parse(string $value, \DateTimeZone $timezone): \DateTimeImmutable
    {
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
            throw new InvalidTravelDatesException('Укажите существующую дату в формате YYYY-MM-DD.');
        }

        return new \DateTimeImmutable($value, $timezone);
    }
}
