<?php

declare(strict_types=1);

namespace Par\Time\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Par\Time\DayOfWeek;
use Par\Time\Month;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class EnumsTest extends TestCase
{
    #[DataProvider('months')]
    public function testMonthsRollAroundTheYear(Month $month, int $months, Month $expected): void
    {
        self::assertSame($expected, $month->plus($months));
        self::assertSame($month, $expected->minus($months));
    }

    /**
     * @return iterable<array{Month, int, Month}>
     */
    public static function months(): iterable
    {
        yield [Month::JANUARY, 0, Month::JANUARY];
        yield [Month::DECEMBER, 1, Month::JANUARY];
        yield [Month::JANUARY, -1, Month::DECEMBER];
        yield [Month::MARCH, 24, Month::MARCH];
        yield [Month::MARCH, -15, Month::DECEMBER];
        // The largest and smallest integer leave a remainder of 7 and -8.
        yield [Month::JANUARY, PHP_INT_MAX, Month::AUGUST];
        yield [Month::JANUARY, PHP_INT_MIN, Month::MAY];
    }

    #[DataProvider('days')]
    public function testDaysRollAroundTheWeek(DayOfWeek $day, int $days, DayOfWeek $expected): void
    {
        self::assertSame($expected, $day->plus($days));
        self::assertSame($day, $expected->minus($days));
    }

    /**
     * @return iterable<array{DayOfWeek, int, DayOfWeek}>
     */
    public static function days(): iterable
    {
        yield [DayOfWeek::MONDAY, 0, DayOfWeek::MONDAY];
        yield [DayOfWeek::SUNDAY, 1, DayOfWeek::MONDAY];
        yield [DayOfWeek::MONDAY, -1, DayOfWeek::SUNDAY];
        yield [DayOfWeek::FRIDAY, 14, DayOfWeek::FRIDAY];
        yield [DayOfWeek::MONDAY, -15, DayOfWeek::SUNDAY];
    }

    public function testLengthOfMonths(): void
    {
        $lengths = array_map(static fn (Month $month): int => $month->length(false), Month::cases());

        self::assertSame([31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31], $lengths);
        self::assertSame(29, Month::FEBRUARY->length(true));
    }

    public function testUsesTheTimezoneOfTheDateTimeAndTheClock(): void
    {
        // In UTC, this is still Sunday 31 January.
        $dateTime = new DateTimeImmutable('2027-02-01 00:30', new DateTimeZone('Europe/Amsterdam'));

        self::assertSame(Month::FEBRUARY, Month::fromNative($dateTime));
        self::assertSame(DayOfWeek::MONDAY, DayOfWeek::fromNative($dateTime));
        self::assertSame(Month::FEBRUARY, Month::now(new MockClock($dateTime)));
        self::assertSame(Month::JANUARY, Month::now(new MockClock($dateTime, 'UTC')));
        self::assertSame(DayOfWeek::SUNDAY, DayOfWeek::now(new MockClock($dateTime, 'UTC')));
    }
}
