<?php

declare(strict_types=1);

namespace Par\Time\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Par\Collections\HashSet;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use Par\Time\DayOfWeek;
use Par\Time\Exception\InvalidDateException;
use Par\Time\LocalDate;
use Par\Time\Month;
use Par\Time\YearMonth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class LocalDateTest extends TestCase
{
    public function testCreatesADate(): void
    {
        $date = LocalDate::of(2027, Month::JANUARY, 31);

        self::assertSame(2027, $date->getYear());
        self::assertSame(Month::JANUARY, $date->getMonth());
        self::assertSame(31, $date->getDayOfMonth());
        self::assertTrue($date->equals(LocalDate::of(2027, 1, 31)));
        self::assertTrue($date->equals(LocalDate::parse('2027-01-31')));
    }

    #[DataProvider('invalidDates')]
    public function testRejectsADateThatDoesNotExist(int $year, int $month, int $day, string $message): void
    {
        $this->expectExceptionObject(new InvalidDateException($message));

        LocalDate::of($year, $month, $day);
    }

    /**
     * @return iterable<array{int, int, int, string}>
     */
    public static function invalidDates(): iterable
    {
        yield [2027, 2, 29, 'Day 29 does not exist in 2027-02'];
        yield [2027, 4, 31, 'Day 31 does not exist in 2027-04'];
        yield [2027, 1, 0, 'Day 0 does not exist in 2027-01'];
        yield [2027, 13, 1, 'The month 13 is not between 1 and 12'];
        yield [10000, 1, 1, 'The year 10000 is not between 1 and 9999'];
    }

    public function testCreatesADateFromTheDayOfTheYear(): void
    {
        self::assertSame('2027-01-01', LocalDate::ofYearDay(2027, 1)->toString());
        self::assertSame('2027-03-01', LocalDate::ofYearDay(2027, 60)->toString());
        self::assertSame('2028-02-29', LocalDate::ofYearDay(2028, 60)->toString());
        self::assertSame('2027-12-31', LocalDate::ofYearDay(2027, 365)->toString());
        self::assertSame('9999-12-31', LocalDate::ofYearDay(9999, 365)->toString());
        self::assertSame('2028-12-31', LocalDate::ofYearDay(2028, 366)->toString());
    }

    #[DataProvider('invalidDaysOfTheYear')]
    public function testRejectsADayThatTheYearDoesNotHave(int $year, int $dayOfYear, string $message): void
    {
        $this->expectExceptionObject(new InvalidDateException($message));

        LocalDate::ofYearDay($year, $dayOfYear);
    }

    /**
     * @return iterable<array{int, int, string}>
     */
    public static function invalidDaysOfTheYear(): iterable
    {
        yield [2027, 0, 'Day 0 of the year 2027 is not between 1 and 365'];
        yield [2027, 366, 'Day 366 of the year 2027 is not between 1 and 365'];
        yield [2028, 367, 'Day 367 of the year 2028 is not between 1 and 366'];
        yield [0, 1, 'The year 0 is not between 1 and 9999'];
    }

    #[DataProvider('invalidTexts')]
    public function testRejectsInvalidText(string $text): void
    {
        $this->expectException(InvalidDateException::class);

        LocalDate::parse($text);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidTexts(): iterable
    {
        yield [''];
        yield ['tomorrow'];
        yield ['2027-1-31'];
        yield ['20270131'];
        yield ['31-01-2027'];
        yield ['2027-02-30'];
        yield ['2027-01-31T12:00:00Z'];
        yield ["2027-01-31\n"];
    }

    public function testUsesTheTimezoneOfTheDateTimeAndTheClock(): void
    {
        $dateTime = new DateTimeImmutable('2027-02-01 00:30', new DateTimeZone('Europe/Amsterdam'));

        self::assertSame('2027-02-01', LocalDate::fromNative($dateTime)->toString());
        self::assertSame('2027-02-01', LocalDate::now(new MockClock($dateTime))->toString());
        self::assertSame('2027-01-31', LocalDate::now(new MockClock($dateTime, 'UTC'))->toString());
    }

    public function testRejectsADateTimeOutsideTheRange(): void
    {
        $this->expectException(InvalidDateException::class);

        LocalDate::fromNative((new DateTimeImmutable())->setDate(10000, 1, 1));
    }

    /**
     * Compares with the calculations of PHP, for days spread over the whole range.
     */
    public function testAgreesWithPhpOnEveryPartOfTheCalendar(): void
    {
        $utc = new DateTimeZone('UTC');
        $first = LocalDate::of(1, 1, 1);
        $native = new DateTimeImmutable('0001-01-01', $utc);

        for ($days = 0; $days < 3652059; $days += 997) {
            $expected = $native->modify("+$days days");
            $date = $first->plusDays($days);

            self::assertSame($expected->format('Y-m-d'), $date->toString());
            self::assertSame((int) $expected->format('N'), $date->getDayOfWeek()->value);
            self::assertSame((int) $expected->format('z') + 1, $date->getDayOfYear());
            self::assertTrue($date->equals(LocalDate::ofYearDay($date->getYear(), $date->getDayOfYear())));
            self::assertSame($days, $first->daysUntil($date));
            self::assertSame(-$days, $date->daysUntil($first));
        }
    }

    public function testAddsAndSubtractsDaysAndWeeks(): void
    {
        $date = LocalDate::of(2027, 12, 31);

        self::assertSame('2028-01-01', $date->plusDays(1)->toString());
        self::assertSame('2027-12-30', $date->minusDays(1)->toString());
        self::assertSame('2027-12-30', $date->plusDays(-1)->toString());
        self::assertSame('2028-01-14', $date->plusWeeks(2)->toString());
        self::assertSame('2027-12-17', $date->minusWeeks(2)->toString());
        self::assertSame(DayOfWeek::FRIDAY, $date->getDayOfWeek());
    }

    public function testKeepsTheLastValidDay(): void
    {
        $date = LocalDate::of(2027, 1, 31);

        self::assertSame('2027-02-28', $date->plusMonths(1)->toString());
        self::assertSame('2028-02-29', $date->plusMonths(13)->toString());
        self::assertSame('2027-03-31', $date->plusMonths(2)->toString());
        self::assertSame('2026-11-30', $date->minusMonths(2)->toString());
        self::assertSame('2027-02-28', $date->withMonth(2)->toString());

        $leapDay = LocalDate::of(2028, 2, 29);

        self::assertSame('2029-02-28', $leapDay->plusYears(1)->toString());
        self::assertSame('2024-02-29', $leapDay->minusYears(4)->toString());
        self::assertSame('2027-02-28', $leapDay->withYear(2027)->toString());
    }

    public function testReplacesTheDayOfTheMonth(): void
    {
        self::assertSame('2027-02-01', LocalDate::of(2027, 2, 28)->withDayOfMonth(1)->toString());

        $this->expectException(InvalidDateException::class);
        LocalDate::of(2027, 2, 28)->withDayOfMonth(29);
    }

    /**
     * @param callable(LocalDate): LocalDate $calculate
     */
    #[DataProvider('calculationsOutsideTheRange')]
    public function testRejectsAResultOutsideTheRange(string $date, callable $calculate): void
    {
        $this->expectException(InvalidDateException::class);

        $calculate(LocalDate::parse($date));
    }

    /**
     * @return iterable<array{string, callable(LocalDate): LocalDate}>
     */
    public static function calculationsOutsideTheRange(): iterable
    {
        yield ['0001-01-01', static fn (LocalDate $date): LocalDate => $date->minusDays(1)];
        yield ['9999-12-31', static fn (LocalDate $date): LocalDate => $date->plusDays(1)];
        yield ['9999-12-31', static fn (LocalDate $date): LocalDate => $date->plusMonths(1)];
        yield ['0001-01-01', static fn (LocalDate $date): LocalDate => $date->minusYears(1)];
        yield ['2027-01-31', static fn (LocalDate $date): LocalDate => $date->plusDays(PHP_INT_MAX)];
        yield ['2027-01-31', static fn (LocalDate $date): LocalDate => $date->minusDays(PHP_INT_MIN)];
        yield ['2027-01-31', static fn (LocalDate $date): LocalDate => $date->plusWeeks(PHP_INT_MAX)];
        yield ['2027-01-31', static fn (LocalDate $date): LocalDate => $date->minusWeeks(PHP_INT_MAX)];
    }

    public function testReachesTheLimitsOfTheRange(): void
    {
        self::assertSame('0001-01-01', LocalDate::of(1, 1, 2)->minusDays(1)->toString());
        self::assertSame('9999-12-31', LocalDate::of(9999, 12, 30)->plusDays(1)->toString());
    }

    public function testConvertsToTheStartOfTheDay(): void
    {
        $amsterdam = new DateTimeZone('Europe/Amsterdam');

        self::assertSame(
            '2027-01-31T00:00:00+01:00',
            LocalDate::of(2027, 1, 31)->toNative($amsterdam)->format(DATE_ATOM)
        );

        // The clock went from 00:00 to 01:00 on this date.
        self::assertSame(
            '2018-11-04T01:00:00-02:00',
            LocalDate::of(2018, 11, 4)->toNative(new DateTimeZone('America/Sao_Paulo'))->format(DATE_ATOM)
        );
    }

    public function testCompares(): void
    {
        $date = LocalDate::of(2027, 1, 31);

        self::assertTrue($date->isBefore(LocalDate::of(2027, 2, 1)));
        self::assertTrue($date->isAfter(LocalDate::of(2026, 12, 31)));
        self::assertFalse($date->isBefore(LocalDate::of(2027, 1, 31)));
        self::assertFalse($date->isAfter(LocalDate::of(2027, 1, 31)));
        self::assertSame(Order::Equal, $date->compare(LocalDate::of(2027, 1, 31)));
        self::assertFalse($date->equals(LocalDate::of(2027, 1, 30)));
        self::assertFalse($date->equals(null));

        $this->expectException(IncomparableException::class);
        $date->compare(YearMonth::of(2027, 1));
    }

    public function testWorksWithComparatorsAndCollections(): void
    {
        $dates = [LocalDate::of(2027, 2, 1), LocalDate::of(2027, 1, 31), LocalDate::of(2027, 2, 1)];

        self::assertCount(2, HashSet::from($dates));
        self::assertTrue(HashSet::from($dates)->contains(LocalDate::parse('2027-01-31')));

        $order = Comparators::values();
        usort($dates, static fn (LocalDate $a, LocalDate $b): int => $order->compare($a, $b)->value);

        self::assertSame(['2027-01-31', '2027-02-01', '2027-02-01'], array_map(strval(...), $dates));
    }

    public function testConvertsToTextAndBack(): void
    {
        $date = LocalDate::of(33, 4, 3);

        self::assertSame('0033-04-03', (string) $date);
        self::assertSame('"0033-04-03"', json_encode($date));
        self::assertTrue($date->equals(unserialize(serialize($date))));
    }
}
