<?php

declare(strict_types=1);

namespace Par\Time\Tests;

use DateTimeImmutable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use Par\Time\Exception\InvalidDateException;
use Par\Time\Month;
use Par\Time\Year;
use Par\Time\YearMonth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class YearMonthTest extends TestCase
{
    public function testCreatesAMonth(): void
    {
        $month = YearMonth::of(2027, Month::JANUARY);

        self::assertSame(2027, $month->getYear());
        self::assertSame(Month::JANUARY, $month->getMonth());
        self::assertTrue($month->equals(YearMonth::of(2027, 1)));
        self::assertTrue($month->equals(YearMonth::parse('2027-01')));
        self::assertTrue($month->equals(YearMonth::fromNative(new DateTimeImmutable('2027-01-31'))));
        self::assertTrue($month->equals(YearMonth::now(new MockClock('2027-01-31'))));
    }

    #[DataProvider('invalidMonths')]
    public function testRejectsAMonthThatDoesNotExist(int $year, int $month, string $message): void
    {
        $this->expectExceptionObject(new InvalidDateException($message));

        YearMonth::of($year, $month);
    }

    /**
     * @return iterable<array{int, int, string}>
     */
    public static function invalidMonths(): iterable
    {
        yield [2027, 0, 'The month 0 is not between 1 and 12'];
        yield [2027, 13, 'The month 13 is not between 1 and 12'];
        yield [0, 1, 'The year 0 is not between 1 and 9999'];
    }

    #[DataProvider('invalidTexts')]
    public function testRejectsInvalidText(string $text): void
    {
        $this->expectException(InvalidDateException::class);

        YearMonth::parse($text);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidTexts(): iterable
    {
        yield ['2027'];
        yield ['2027-1'];
        yield ['2027-13'];
        yield ['2027-01-31'];
        yield ["2027-01\n"];
    }

    public function testReturnsDays(): void
    {
        $february = YearMonth::of(2028, Month::FEBRUARY);

        self::assertSame(29, $february->lengthOfMonth());
        self::assertSame('2028-02-05', $february->atDay(5)->toString());
        self::assertSame('2028-02-29', $february->atEndOfMonth()->toString());

        $this->expectException(InvalidDateException::class);
        $february->atDay(30);
    }

    public function testCalculates(): void
    {
        $month = YearMonth::of(2027, Month::NOVEMBER);

        self::assertSame('2028-01', $month->plusMonths(2)->toString());
        self::assertSame('2026-12', $month->minusMonths(11)->toString());
        self::assertSame('2025-11', $month->plusMonths(-24)->toString());
        self::assertSame('2030-11', $month->plusYears(3)->toString());
        self::assertSame('2024-11', $month->minusYears(3)->toString());
    }

    public function testReachesTheLimitsOfTheRange(): void
    {
        self::assertSame('0001-01', YearMonth::of(1, 2)->minusMonths(1)->toString());
        self::assertSame('9999-12', YearMonth::of(9999, 11)->plusMonths(1)->toString());
    }

    #[DataProvider('amountsOutsideTheRange')]
    public function testRejectsAResultOutsideTheRange(int $months): void
    {
        $this->expectException(InvalidDateException::class);

        YearMonth::of(1, 1)->minusMonths($months);
    }

    /**
     * @return iterable<array{int}>
     */
    public static function amountsOutsideTheRange(): iterable
    {
        yield [1];
        yield [-9999 * 12];
        yield [PHP_INT_MAX];
        yield [PHP_INT_MIN];
    }

    public function testCompares(): void
    {
        $month = YearMonth::of(2027, 1);

        self::assertTrue($month->isBefore(YearMonth::of(2027, 2)));
        self::assertTrue($month->isAfter(YearMonth::of(2026, 12)));
        self::assertFalse($month->isBefore(YearMonth::of(2027, 1)));
        self::assertFalse($month->isAfter(YearMonth::of(2027, 1)));
        self::assertSame(Order::Greater, $month->compare(YearMonth::of(2026, 12)));
        self::assertFalse($month->equals(YearMonth::of(2028, 1)));
        self::assertFalse($month->equals(null));
        self::assertSame($month->hash(), YearMonth::of(2027, 1)->hash());

        $this->expectException(IncomparableException::class);
        $month->compare(Year::of(2027));
    }

    public function testConvertsToText(): void
    {
        self::assertSame('2027-01', (string) YearMonth::of(2027, 1));
        self::assertSame('"2027-01"', json_encode(YearMonth::of(2027, 1)));
    }
}
