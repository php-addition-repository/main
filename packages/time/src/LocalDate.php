<?php

declare(strict_types=1);

namespace Par\Time;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use Par\Comparison\Comparable;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Hashable;
use Par\Comparison\Order;
use Par\Time\Exception\InvalidDateException;
use Psr\Clock\ClockInterface;
use Stringable;

use function intdiv;
use function min;
use function preg_match;
use function sprintf;

/**
 * A date without a time or timezone, such as a date of birth or a due date.
 *
 * @implements Hashable<LocalDate>
 */
final readonly class LocalDate implements Comparable, Hashable, JsonSerializable, Stringable
{
    private const int SECONDS_PER_DAY = 86400;

    /**
     * @param int<1, 31> $day
     */
    private function __construct(private YearMonth $yearMonth, private int $day)
    {
    }

    /**
     * @param Month|int $month a month, or a number from 1 to 12
     *
     * @throws InvalidDateException when the date does not exist, or the year is not between 1 and 9999
     */
    public static function of(int $year, Month|int $month, int $day): self
    {
        $yearMonth = YearMonth::of($year, $month);

        if ($day < 1 || $day > $yearMonth->lengthOfMonth()) {
            throw InvalidDateException::fromDay($yearMonth, $day);
        }

        return new self($yearMonth, $day);
    }

    /**
     * @param int $dayOfYear the number of the day in the year, where 1 January is 1
     *
     * @throws InvalidDateException when the year does not have that day, or is not between 1 and 9999
     */
    public static function ofYearDay(int $year, int $dayOfYear): self
    {
        $length = Year::of($year)->length();

        if ($dayOfYear < 1 || $dayOfYear > $length) {
            throw InvalidDateException::fromDayOfYear($year, $dayOfYear, $length);
        }

        return self::of($year, Month::JANUARY, 1)->plusDays($dayOfYear - 1);
    }

    /**
     * Reads a date in the format of ISO 8601, such as "2027-01-31".
     *
     * @throws InvalidDateException when the text has another format, or the date does not exist
     */
    public static function parse(string $text): self
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $text, $matches) !== 1) {
            throw InvalidDateException::fromText($text, 'YYYY-MM-DD');
        }

        return self::of((int) $matches[1], (int) $matches[2], (int) $matches[3]);
    }

    /**
     * Returns the date that the date-time shows in its own timezone.
     *
     * @throws InvalidDateException when the year is not between 1 and 9999
     */
    public static function fromNative(DateTimeInterface $dateTime): self
    {
        return YearMonth::fromNative($dateTime)->atDay((int) $dateTime->format('j'));
    }

    /**
     * Returns the current date, according to the clock and its timezone.
     */
    public static function now(ClockInterface $clock): self
    {
        return self::fromNative($clock->now());
    }

    /**
     * @return int<1, 9999>
     */
    public function getYear(): int
    {
        return $this->yearMonth->getYear();
    }

    public function getMonth(): Month
    {
        return $this->yearMonth->getMonth();
    }

    /**
     * @return int<1, 31>
     */
    public function getDayOfMonth(): int
    {
        return $this->day;
    }

    public function getDayOfWeek(): DayOfWeek
    {
        // 1 January 1970 was a Thursday.
        return DayOfWeek::THURSDAY->plus($this->epochDay());
    }

    /**
     * Returns the number of the day in the year, where 1 January is 1.
     */
    public function getDayOfYear(): int
    {
        return self::of($this->getYear(), Month::JANUARY, 1)->daysUntil($this) + 1;
    }

    /**
     * Returns the number of days from this date to the other date. It is negative when the other date is earlier.
     */
    public function daysUntil(self $other): int
    {
        return $other->epochDay() - $this->epochDay();
    }

    public function toYearMonth(): YearMonth
    {
        return $this->yearMonth;
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusDays(int $days): self
    {
        return $this->addDays($days);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusWeeks(int $weeks): self
    {
        return $this->addDays($weeks * 7);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusWeeks(int $weeks): self
    {
        return $this->addDays($weeks * -7);
    }

    /**
     * Adds months. When the new month is too short for the day, the result is the last day of that month: 31 January
     * plus one month is 28 or 29 February.
     *
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusMonths(int $months): self
    {
        return $this->in($this->yearMonth->plusMonths($months));
    }

    /**
     * Subtracts months. When the new month is too short for the day, the result is the last day of that month.
     *
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusMonths(int $months): self
    {
        return $this->in($this->yearMonth->minusMonths($months));
    }

    /**
     * Adds years. 29 February becomes 28 February when the new year is not a leap year.
     *
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusYears(int $years): self
    {
        return $this->in($this->yearMonth->plusYears($years));
    }

    /**
     * Subtracts years. 29 February becomes 28 February when the new year is not a leap year.
     *
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusYears(int $years): self
    {
        return $this->in($this->yearMonth->minusYears($years));
    }

    /**
     * Returns this date in another year. 29 February becomes 28 February when that is not a leap year.
     *
     * @throws InvalidDateException when the year is not between 1 and 9999
     */
    public function withYear(int $year): self
    {
        return $this->in(YearMonth::of($year, $this->getMonth()));
    }

    /**
     * Returns this date in another month of the same year. When that month is too short for the day, the result is the
     * last day of that month.
     *
     * @param Month|int $month a month, or a number from 1 to 12
     *
     * @throws InvalidDateException when the number is not between 1 and 12
     */
    public function withMonth(Month|int $month): self
    {
        return $this->in(YearMonth::of($this->getYear(), $month));
    }

    /**
     * Returns another day of the same month.
     *
     * @throws InvalidDateException when the month does not have that day
     */
    public function withDayOfMonth(int $day): self
    {
        return $this->yearMonth->atDay($day);
    }

    public function isBefore(self $other): bool
    {
        return $this->index() < $other->index();
    }

    public function isAfter(self $other): bool
    {
        return $this->index() > $other->index();
    }

    /**
     * @throws IncomparableException when the other value is not a date
     */
    public function compare(Comparable $other): Order
    {
        if (!$other instanceof self) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->index() <=> $other->index());
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->index() === $other->index();
    }

    public function hash(): int
    {
        return $this->index();
    }

    /**
     * Returns the start of this date in the timezone. That is midnight, or the first moment after it when the clock
     * skips midnight on this date.
     */
    public function toNative(DateTimeZone $timezone): DateTimeImmutable
    {
        return new DateTimeImmutable($this->toString() . ' 00:00:00', $timezone);
    }

    /**
     * Returns the date in the format of ISO 8601, such as "2027-01-31".
     */
    public function toString(): string
    {
        return sprintf('%s-%02d', $this->yearMonth->toString(), $this->day);
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    /**
     * Returns the same day in another month, or its last day when it is too short.
     */
    private function in(YearMonth $yearMonth): self
    {
        return new self($yearMonth, min($this->day, $yearMonth->lengthOfMonth()));
    }

    /**
     * @param int|float $days a float when the number does not fit in an integer
     */
    private function addDays(int|float $days): self
    {
        $epochDay = $this->epochDay() + $days;

        if ($epochDay < self::of(1, 1, 1)->epochDay() || $epochDay > self::of(9999, 12, 31)->epochDay()) {
            throw InvalidDateException::outOfRange();
        }

        return self::fromNative(new DateTimeImmutable('@' . (int) $epochDay * self::SECONDS_PER_DAY));
    }

    /**
     * Returns the number of days since 1 January 1970.
     */
    private function epochDay(): int
    {
        return intdiv($this->toNative(new DateTimeZone('UTC'))->getTimestamp(), self::SECONDS_PER_DAY);
    }

    /**
     * Returns a number that is unique for this date and higher for a later date, such as 20270131.
     */
    private function index(): int
    {
        return ($this->getYear() * 100 + $this->getMonth()->value) * 100 + $this->day;
    }
}
