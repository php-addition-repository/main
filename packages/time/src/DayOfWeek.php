<?php

declare(strict_types=1);

namespace Par\Time;

use DateTimeInterface;
use Psr\Clock\ClockInterface;

/**
 * A day of the week. The values follow ISO 8601, from 1 (Monday) to 7 (Sunday).
 */
enum DayOfWeek: int
{
    case MONDAY = 1;
    case TUESDAY = 2;
    case WEDNESDAY = 3;
    case THURSDAY = 4;
    case FRIDAY = 5;
    case SATURDAY = 6;
    case SUNDAY = 7;

    /**
     * Returns the day of the week that the date-time shows in its own timezone.
     */
    public static function fromNative(DateTimeInterface $dateTime): self
    {
        return self::from((int) $dateTime->format('N'));
    }

    /**
     * Returns the current day of the week, according to the clock and its timezone.
     */
    public static function now(ClockInterface $clock): self
    {
        return self::fromNative($clock->now());
    }

    /**
     * Returns the day that is a number of days later. Monday follows Sunday. The number may be negative.
     */
    public function plus(int $days): self
    {
        // The remainder is negative for a negative number, so 7 is added before the second division.
        return self::from(($this->value - 1 + $days % 7 + 7) % 7 + 1);
    }

    /**
     * Returns the day that is a number of days earlier. Sunday precedes Monday. The number may be negative.
     */
    public function minus(int $days): self
    {
        return $this->plus(-($days % 7));
    }
}
