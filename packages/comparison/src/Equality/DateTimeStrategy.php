<?php

declare(strict_types=1);

namespace Par\Comparison\Equality;

use DateTimeInterface;

/**
 * Two date-times are equal when their concrete class, timezone and moment in time, including microseconds, are the same.
 *
 * @internal
 */
final readonly class DateTimeStrategy implements EqualityStrategy
{
    /**
     * The moment in time with microseconds, and the timezone. Together these also determine the local date-time.
     */
    private const string FORMAT = 'U.u e';

    public function equals(mixed $value, mixed $otherValue): ?bool
    {
        if (!$value instanceof DateTimeInterface || !$otherValue instanceof DateTimeInterface) {
            return null;
        }

        return self::describe($value) === self::describe($otherValue);
    }

    /**
     * Returns everything that determines equality, so that two date-times are equal when their descriptions are the same.
     */
    public static function describe(DateTimeInterface $value): string
    {
        return $value::class . ' ' . $value->format(self::FORMAT);
    }
}
