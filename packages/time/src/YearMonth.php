<?php

declare(strict_types=1);

namespace Par\Time;

use DateTimeInterface;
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
use function is_int;
use function preg_match;
use function sprintf;

/**
 * A month of a specific year, such as January 2027.
 *
 * @implements Hashable<YearMonth>
 */
final readonly class YearMonth implements Comparable, Hashable, JsonSerializable, Stringable
{
    private function __construct(private Year $year, private Month $month)
    {
    }

    /**
     * @param Month|int $month a month, or a number from 1 to 12
     *
     * @throws InvalidDateException when the year is not between 1 and 9999, or the month not between 1 and 12
     */
    public static function of(int $year, Month|int $month): self
    {
        if (is_int($month)) {
            $month = Month::tryFrom($month) ?? throw InvalidDateException::fromMonth($month);
        }

        return new self(Year::of($year), $month);
    }

    /**
     * Reads a month in the format of ISO 8601, such as "2027-01".
     *
     * @throws InvalidDateException when the text has another format, or the month does not exist
     */
    public static function parse(string $text): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/D', $text, $matches) !== 1) {
            throw InvalidDateException::fromText($text, 'YYYY-MM');
        }

        return self::of((int) $matches[1], (int) $matches[2]);
    }

    /**
     * Returns the month that the date-time shows in its own timezone.
     *
     * @throws InvalidDateException when the year is not between 1 and 9999
     */
    public static function fromNative(DateTimeInterface $dateTime): self
    {
        return new self(Year::fromNative($dateTime), Month::fromNative($dateTime));
    }

    /**
     * Returns the current month, according to the clock and its timezone.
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
        return $this->year->toInt();
    }

    public function getMonth(): Month
    {
        return $this->month;
    }

    /**
     * Returns the number of days in this month.
     *
     * @return int<28, 31>
     */
    public function lengthOfMonth(): int
    {
        return $this->month->length($this->year->isLeap());
    }

    /**
     * Returns the given day of this month.
     *
     * @throws InvalidDateException when this month does not have that day
     */
    public function atDay(int $day): LocalDate
    {
        return LocalDate::of($this->getYear(), $this->month, $day);
    }

    /**
     * Returns the last day of this month.
     */
    public function atEndOfMonth(): LocalDate
    {
        return $this->atDay($this->lengthOfMonth());
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusMonths(int $months): self
    {
        return $this->add($months);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusMonths(int $months): self
    {
        return $this->add(-$months);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function plusYears(int $years): self
    {
        return new self($this->year->plusYears($years), $this->month);
    }

    /**
     * @throws InvalidDateException when the result is not between the years 1 and 9999
     */
    public function minusYears(int $years): self
    {
        return new self($this->year->minusYears($years), $this->month);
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
     * @throws IncomparableException when the other value is not a month of a year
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
     * Returns the month in the format of ISO 8601, such as "2027-01".
     */
    public function toString(): string
    {
        return sprintf('%s-%02d', $this->year->toString(), $this->month->value);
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
     * @param int|float $months a float when the number does not fit in an integer
     */
    private function add(int|float $months): self
    {
        $index = $this->index() + $months;

        if ($index < 12 || $index >= 10000 * 12) {
            throw InvalidDateException::outOfRange();
        }

        $index = (int) $index;

        return self::of(intdiv($index, 12), $index % 12 + 1);
    }

    /**
     * Returns the number of months since the start of the year 0.
     */
    private function index(): int
    {
        return $this->getYear() * 12 + $this->month->value - 1;
    }
}
