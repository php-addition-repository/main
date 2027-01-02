<?php

declare(strict_types=1);

namespace Par\Time\Exception;

use InvalidArgumentException;
use Par\Time\YearMonth;

use function sprintf;

/**
 * Thrown for a date, or a part of a date, that does not exist or is outside the supported range.
 */
final class InvalidDateException extends InvalidArgumentException
{
    public static function fromYear(int $year): self
    {
        return new self(sprintf('The year %d is not between 1 and 9999', $year));
    }

    public static function fromMonth(int $month): self
    {
        return new self(sprintf('The month %d is not between 1 and 12', $month));
    }

    public static function fromDay(YearMonth $yearMonth, int $day): self
    {
        return new self(sprintf('Day %d does not exist in %s', $day, $yearMonth->toString()));
    }

    public static function fromDayOfYear(int $year, int $dayOfYear, int $length): self
    {
        return new self(sprintf('Day %d of the year %d is not between 1 and %d', $dayOfYear, $year, $length));
    }

    /**
     * @param string $format the expected format, such as "YYYY-MM-DD"
     */
    public static function fromText(string $text, string $format): self
    {
        return new self(sprintf('"%s" does not have the format %s', $text, $format));
    }

    public static function outOfRange(): self
    {
        return new self('The result is not between the years 1 and 9999');
    }
}
