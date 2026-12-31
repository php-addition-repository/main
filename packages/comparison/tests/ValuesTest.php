<?php

declare(strict_types=1);

namespace Par\Comparison\Tests;

use ArrayIterator;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Generator;
use LogicException;
use Par\Comparison\Equable;
use Par\Comparison\Equality\DateTimeStrategy;
use Par\Comparison\Equality\EquableStrategy;
use Par\Comparison\Equality\IdentityStrategy;
use Par\Comparison\Values;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Values::class)]
#[CoversClass(IdentityStrategy::class)]
#[CoversClass(EquableStrategy::class)]
#[CoversClass(DateTimeStrategy::class)]
final class ValuesTest extends TestCase
{
    #[DataProvider('provideValuePairs')]
    public function testEqualsIsStrictAndSymmetric(mixed $value, mixed $otherValue, bool $expected): void
    {
        self::assertSame($expected, Values::equals($value, $otherValue));
        self::assertSame($expected, Values::equals($otherValue, $value));
    }

    /**
     * @return iterable<string, array{mixed, mixed, bool}>
     */
    public static function provideValuePairs(): iterable
    {
        $object = new stdClass();

        yield 'same integer' => [1, 1, true];
        yield 'different integers' => [1, 2, false];
        yield 'integer and float' => [1, 1.0, false];
        yield 'integer and numeric string' => [1, '1', false];
        yield 'integer and boolean' => [1, true, false];
        yield 'same string' => ['foo', 'foo', true];
        yield 'null and null' => [null, null, true];
        yield 'null and empty string' => [null, '', false];
        yield 'null and false' => [null, false, false];
        yield 'not a number' => [NAN, NAN, false];
        yield 'same array' => [[1, 2], [1, 2], true];
        yield 'same object' => [$object, $object, true];
        yield 'different object instances' => [$object, new stdClass(), false];

        yield 'equal equables' => [new Label('foo'), new Label('foo'), true];
        yield 'unequal equables' => [new Label('foo'), new Label('bar'), false];
        yield 'equable and matching scalar' => [new Label('foo'), 'foo', false];
        yield 'equable and other object' => [new Label('foo'), $object, false];
        yield 'equable and null' => [new Label('foo'), null, false];

        $utc = new DateTimeZone('UTC');
        $dateTime = new DateTimeImmutable('2024-01-01 10:00:00.123456', $utc);

        yield 'same immutable date-time' => [
            $dateTime, new DateTimeImmutable('2024-01-01 10:00:00.123456', $utc), true,
        ];
        yield 'same mutable date-time' => [
            new DateTime('2024-01-01 10:00:00.123456', $utc), new DateTime('2024-01-01 10:00:00.123456', $utc), true,
        ];
        yield 'date-times of different classes' => [
            $dateTime, new DateTime('2024-01-01 10:00:00.123456', $utc), false,
        ];
        yield 'date-times with different microseconds' => [
            $dateTime, new DateTimeImmutable('2024-01-01 10:00:00.123457', $utc), false,
        ];
        yield 'date-times with different local times' => [
            $dateTime, new DateTimeImmutable('2024-01-01 11:00:00.123456', $utc), false,
        ];
        yield 'same local time in different timezones' => [
            $dateTime, new DateTimeImmutable('2024-01-01 10:00:00.123456', new DateTimeZone('Europe/Amsterdam')), false,
        ];
        $equableDateTime = new EquableDateTime('2024-01-01 10:00:00.123456', $utc);

        yield 'equable date-times decide their own equality' => [
            $equableDateTime, new EquableDateTime('2030-12-31 23:59:59', $utc), true,
        ];
        yield 'equable date-time and plain date-time' => [$equableDateTime, $dateTime, false];
        yield 'same instant in different timezones' => [
            $dateTime, $dateTime->setTimezone(new DateTimeZone('Europe/Amsterdam')), false,
        ];
        yield 'repeated local time when daylight saving time ends' => [
            (new DateTimeImmutable('2026-10-25 00:30:00', $utc))->setTimezone(new DateTimeZone('Europe/Amsterdam')),
            (new DateTimeImmutable('2026-10-25 01:30:00', $utc))->setTimezone(new DateTimeZone('Europe/Amsterdam')),
            false,
        ];
        yield 'date-time and its string' => [$dateTime, '2024-01-01 10:00:00.123456', false];
    }

    /**
     * @param list<mixed> $otherValues
     */
    #[DataProvider('provideCandidates')]
    public function testAnyAndNoneHelpers(mixed $value, array $otherValues, bool $matches): void
    {
        self::assertSame($matches, Values::equalsAnyOf($value, ...$otherValues));
        self::assertSame(!$matches, Values::equalsNoneOf($value, ...$otherValues));

        self::assertSame($matches, Values::equalsAnyIn($value, $otherValues));
        self::assertSame(!$matches, Values::equalsNoneIn($value, $otherValues));

        self::assertSame($matches, Values::equalsAnyIn($value, new ArrayIterator($otherValues)));
        self::assertSame(!$matches, Values::equalsNoneIn($value, new ArrayIterator($otherValues)));

        self::assertSame($matches, Values::equalsAnyIn($value, self::generate($otherValues)));
        self::assertSame(!$matches, Values::equalsNoneIn($value, self::generate($otherValues)));
    }

    /**
     * @return iterable<string, array{mixed, list<mixed>, bool}>
     */
    public static function provideCandidates(): iterable
    {
        yield 'no candidates' => [1, [], false];
        yield 'null without candidates' => [null, [], false];
        yield 'first candidate matches' => [1, [1, 2, 3], true];
        yield 'last candidate matches' => [1, [3, 2, 1], true];
        yield 'no candidate matches' => [1, [2, '1', 1.0], false];
        yield 'equable candidate matches' => [new Label('foo'), ['foo', new Label('foo')], true];
        yield 'no equable candidate matches' => [new Label('foo'), ['foo', new Label('bar')], false];
    }

    public function testIterationStopsAtTheFirstMatch(): void
    {
        $candidates = static function (): Generator {
            yield 1;

            throw new LogicException('Iteration continued after a match.');
        };

        self::assertTrue(Values::equalsAnyIn(1, $candidates()));
        self::assertFalse(Values::equalsNoneIn(1, $candidates()));
    }

    /**
     * @param list<mixed> $values
     *
     * @return Generator<int, mixed>
     */
    private static function generate(array $values): Generator
    {
        yield from $values;
    }
}

final readonly class Label implements Equable
{
    public function __construct(private string $text)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->text === $other->text;
    }
}

/**
 * Equal to every other instance, to show that custom equality takes precedence over date-time equality.
 */
final class EquableDateTime extends DateTimeImmutable implements Equable
{
    public function equals(?Equable $other): bool
    {
        return $other instanceof self;
    }
}
