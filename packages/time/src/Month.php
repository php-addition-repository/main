<?php

declare(strict_types=1);

namespace Par\Time;

use DateTimeInterface;
use Psr\Clock\ClockInterface;

/**
 * A month of the year, from 1 (January) to 12 (December).
 */
enum Month: int
{
    case JANUARY = 1;
    case FEBRUARY = 2;
    case MARCH = 3;
    case APRIL = 4;
    case MAY = 5;
    case JUNE = 6;
    case JULY = 7;
    case AUGUST = 8;
    case SEPTEMBER = 9;
    case OCTOBER = 10;
    case NOVEMBER = 11;
    case DECEMBER = 12;

    /**
     * Returns the month that the date-time shows in its own timezone.
     */
    public static function fromNative(DateTimeInterface $dateTime): self
    {
        return self::from((int) $dateTime->format('n'));
    }

    /**
     * Returns the current month, according to the clock and its timezone.
     */
    public static function now(ClockInterface $clock): self
    {
        return self::fromNative($clock->now());
    }

    /**
     * Returns the number of days in this month.
     *
     * @return int<28, 31>
     */
    public function length(bool $leapYear): int
    {
        return match ($this) {
            self::FEBRUARY => $leapYear ? 29 : 28,
            self::APRIL, self::JUNE, self::SEPTEMBER, self::NOVEMBER => 30,
            default => 31,
        };
    }

    /**
     * Returns the month that is a number of months later. January follows December. The number may be negative.
     */
    public function plus(int $months): self
    {
        // The remainder is negative for a negative number, so 12 is added before the second division.
        return self::from(($this->value - 1 + $months % 12 + 12) % 12 + 1);
    }

    /**
     * Returns the month that is a number of months earlier. December precedes January. The number may be negative.
     */
    public function minus(int $months): self
    {
        return $this->plus(-($months % 12));
    }
}
