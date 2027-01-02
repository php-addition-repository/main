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

use function is_int;
use function preg_match;
use function sprintf;

/**
 * A year from 1 to 9999, such as 2027.
 *
 * @implements Hashable<Year>
 */
final readonly class Year implements Comparable, Hashable, JsonSerializable, Stringable
{
    /**
     * @param int<1, 9999> $year
     */
    private function __construct(private int $year)
    {
    }

    /**
     * @throws InvalidDateException when the year is not between 1 and 9999
     */
    public static function of(int $year): self
    {
        if ($year < 1 || $year > 9999) {
            throw InvalidDateException::fromYear($year);
        }

        return new self($year);
    }

    /**
     * Reads a year of four digits, such as "2027".
     *
     * @throws InvalidDateException when the text has another format, or the year is 0
     */
    public static function parse(string $text): self
    {
        if (preg_match('/^\d{4}$/D', $text) !== 1) {
            throw InvalidDateException::fromText($text, 'YYYY');
        }

        return self::of((int) $text);
    }

    /**
     * Returns the year that the date-time shows in its own timezone.
     *
     * @throws InvalidDateException when the year is not between 1 and 9999
     */
    public static function fromNative(DateTimeInterface $dateTime): self
    {
        return self::of((int) $dateTime->format('Y'));
    }

    /**
     * Returns the current year, according to the clock and its timezone.
     */
    public static function now(ClockInterface $clock): self
    {
        return self::fromNative($clock->now());
    }

    /**
     * @return int<1, 9999>
     */
    public function toInt(): int
    {
        return $this->year;
    }

    /**
     * Determines whether this year has 29 February.
     */
    public function isLeap(): bool
    {
        return $this->year % 4 === 0 && ($this->year % 100 !== 0 || $this->year % 400 === 0);
    }

    /**
     * Returns the number of days in this year.
     *
     * @return int<365, 366>
     */
    public function length(): int
    {
        return $this->isLeap() ? 366 : 365;
    }

    /**
     * Returns the given month of this year.
     *
     * @param Month|int $month a month, or a number from 1 to 12
     *
     * @throws InvalidDateException when the number is not between 1 and 12
     */
    public function atMonth(Month|int $month): YearMonth
    {
        return YearMonth::of($this->year, $month);
    }

    /**
     * @throws InvalidDateException when the result is not between 1 and 9999
     */
    public function plusYears(int $years): self
    {
        return $this->add($years);
    }

    /**
     * @throws InvalidDateException when the result is not between 1 and 9999
     */
    public function minusYears(int $years): self
    {
        return $this->add(-$years);
    }

    public function isBefore(self $other): bool
    {
        return $this->year < $other->year;
    }

    public function isAfter(self $other): bool
    {
        return $this->year > $other->year;
    }

    /**
     * @throws IncomparableException when the other value is not a year
     */
    public function compare(Comparable $other): Order
    {
        if (!$other instanceof self) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->year <=> $other->year);
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->year === $other->year;
    }

    public function hash(): int
    {
        return $this->year;
    }

    /**
     * Returns the year with four digits, such as "2027".
     */
    public function toString(): string
    {
        return sprintf('%04d', $this->year);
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
     * @param int|float $years a float when the number does not fit in an integer
     */
    private function add(int|float $years): self
    {
        $year = $this->year + $years;

        if (!is_int($year) || $year < 1 || $year > 9999) {
            throw InvalidDateException::outOfRange();
        }

        return new self($year);
    }
}
