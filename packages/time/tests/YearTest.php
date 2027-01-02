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

final class YearTest extends TestCase
{
    public function testCreatesAYear(): void
    {
        self::assertSame(2027, Year::of(2027)->toInt());
        self::assertSame(2027, Year::parse('2027')->toInt());
        self::assertSame(2027, Year::fromNative(new DateTimeImmutable('2027-01-31'))->toInt());
        self::assertSame(2027, Year::now(new MockClock('2027-01-31'))->toInt());
    }

    #[DataProvider('invalidYears')]
    public function testRejectsAYearOutsideTheRange(int $year): void
    {
        $this->expectExceptionObject(new InvalidDateException("The year $year is not between 1 and 9999"));

        Year::of($year);
    }

    /**
     * @return iterable<array{int}>
     */
    public static function invalidYears(): iterable
    {
        yield [0];
        yield [-1];
        yield [10000];
    }

    #[DataProvider('invalidTexts')]
    public function testRejectsInvalidText(string $text): void
    {
        $this->expectException(InvalidDateException::class);

        Year::parse($text);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidTexts(): iterable
    {
        yield [''];
        yield ['27'];
        yield ['02027'];
        yield ['-2027'];
        yield ["2027\n"];
        yield ['0000'];
    }

    public function testLeapYears(): void
    {
        self::assertFalse(Year::of(2027)->isLeap());
        self::assertTrue(Year::of(2028)->isLeap());
        self::assertFalse(Year::of(2100)->isLeap());
        self::assertTrue(Year::of(2000)->isLeap());
        self::assertSame(365, Year::of(2027)->length());
        self::assertSame(366, Year::of(2028)->length());
    }

    public function testCalculates(): void
    {
        self::assertSame(2030, Year::of(2027)->plusYears(3)->toInt());
        self::assertSame(2024, Year::of(2027)->minusYears(3)->toInt());
        self::assertSame(2024, Year::of(2027)->plusYears(-3)->toInt());
        self::assertTrue(Year::of(2027)->atMonth(2)->equals(YearMonth::of(2027, Month::FEBRUARY)));
    }

    #[DataProvider('amountsOutsideTheRange')]
    public function testRejectsAResultOutsideTheRange(int $years): void
    {
        $this->expectException(InvalidDateException::class);

        Year::of(1)->minusYears($years);
    }

    /**
     * @return iterable<array{int}>
     */
    public static function amountsOutsideTheRange(): iterable
    {
        yield [1];
        yield [-9999];
        yield [PHP_INT_MAX];
        yield [PHP_INT_MIN];
    }

    public function testCompares(): void
    {
        $year = Year::of(2027);

        self::assertTrue($year->isBefore(Year::of(2028)));
        self::assertFalse($year->isBefore(Year::of(2027)));
        self::assertTrue($year->isAfter(Year::of(2026)));
        self::assertFalse($year->isAfter(Year::of(2027)));
        self::assertSame(Order::Lesser, $year->compare(Year::of(2028)));
        self::assertSame(Order::Equal, $year->compare(Year::of(2027)));
        self::assertTrue($year->equals(Year::of(2027)));
        self::assertFalse($year->equals(Year::of(2028)));
        self::assertFalse($year->equals(YearMonth::of(2027, 1)));
        self::assertFalse($year->equals(null));
        self::assertSame($year->hash(), Year::of(2027)->hash());
    }

    public function testCannotBeComparedWithAnotherType(): void
    {
        $this->expectException(IncomparableException::class);

        Year::of(2027)->compare(YearMonth::of(2027, 1));
    }

    public function testConvertsToText(): void
    {
        self::assertSame('0033', Year::of(33)->toString());
        self::assertSame('2027', (string) Year::of(2027));
        self::assertSame('"2027"', json_encode(Year::of(2027)));
    }
}
