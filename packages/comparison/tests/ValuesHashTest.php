<?php

declare(strict_types=1);

namespace Par\Comparison\Tests;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Par\Comparison\Equable;
use Par\Comparison\Equality\DateTimeStrategy;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

use function fclose;
use function fopen;

#[CoversClass(Values::class)]
#[CoversClass(DateTimeStrategy::class)]
#[CoversClass(UnhashableException::class)]
final class ValuesHashTest extends TestCase
{
    #[DataProvider('provideEqualValues')]
    public function testEqualValuesHaveTheSameHash(mixed $value, mixed $otherValue): void
    {
        self::assertTrue(Values::equals($value, $otherValue));
        self::assertSame(Values::hash($value), Values::hash($otherValue));
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function provideEqualValues(): iterable
    {
        $object = new stdClass();
        $date = '2027-01-01 12:00:00.123456 UTC';

        yield 'integers' => [1, 1];
        yield 'strings' => ['a', 'a'];
        yield 'floats' => [0.1, 0.1];
        yield 'zero and negative zero' => [0.0, -0.0];
        yield 'booleans' => [true, true];
        yield 'null' => [null, null];
        yield 'enum cases' => [Suit::Hearts, Suit::Hearts];
        yield 'same object' => [$object, $object];
        yield 'immutable date-times' => [new DateTimeImmutable($date), new DateTimeImmutable($date)];
        yield 'mutable date-times' => [new DateTime($date), new DateTime($date)];
        yield 'hashable objects' => [new Code('a'), new Code('A')];
        yield 'empty arrays' => [[], []];
        yield 'nested arrays' => [
            ['a' => [1, null, $object], 'b' => 0.0],
            ['a' => [1, null, $object], 'b' => -0.0],
        ];
    }

    #[DataProvider('provideDifferentValues')]
    public function testDifferentValuesUsuallyHaveADifferentHash(mixed $value, mixed $otherValue): void
    {
        self::assertNotSame(Values::hash($value), Values::hash($otherValue));
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function provideDifferentValues(): iterable
    {
        $date = new DateTimeImmutable('2027-01-01 12:00:00.123456 UTC');

        yield 'integer and numeric string' => [1, '1'];
        yield 'integer and float' => [1, 1.0];
        yield 'integer and boolean' => [1, true];
        yield 'booleans' => [true, false];
        yield 'null and empty string' => [null, ''];
        yield 'floats that are almost equal' => [0.3, 0.1 + 0.2];
        yield 'enum cases with the same name' => [Suit::Hearts, Color::Hearts];
        yield 'backed enum case and its value' => [Color::Hearts, 'hearts'];
        yield 'separate objects' => [new stdClass(), new stdClass()];
        yield 'date-times with different microseconds' => [$date, $date->modify('+1 usec')];
        yield 'date-times in different timezones' => [$date, $date->setTimezone(new DateTimeZone('Europe/Amsterdam'))];
        yield 'date-times of different classes' => [$date, DateTime::createFromImmutable($date)];
        yield 'hashable objects' => [new Code('a'), new Code('b')];
        yield 'arrays with another order' => [['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1]];
        yield 'arrays with other keys' => [['a' => 1], ['b' => 1]];
        yield 'arrays with other types' => [[1], ['1']];
        yield 'arrays with shifted characters' => [['ab', 'c'], ['a', 'bc']];
        yield 'nested array and flat array' => [[[1], 2], [[1, 2]]];
    }

    #[DataProvider('provideStableHashes')]
    public function testTheHashIsTheSameInEveryProcess(mixed $value, int|string $expected): void
    {
        self::assertSame($expected, Values::hash($value));
    }

    /**
     * @return iterable<string, array{mixed, int|string}>
     */
    public static function provideStableHashes(): iterable
    {
        yield 'integer' => [1, 1];
        yield 'string' => ['a', 'a'];
        yield 'float' => [1.5, 'float 3ff8000000000000'];
        yield 'null' => [null, 'null'];
        yield 'enum case' => [Suit::Hearts, 'Par\Comparison\Tests\Suit::Hearts'];
        yield 'backed enum case' => [Color::Hearts, 'Par\Comparison\Tests\Color::Hearts'];
        yield 'date-time' => [new DateTimeImmutable('@1.5'), 'DateTimeImmutable 1.500000 +00:00'];
        yield 'array' => [[1, 'a'], 'array ' . hash('xxh128', 'i0;i1;i1;s1:a;')];
    }

    public function testAResourceKeepsItsHashWhenItIsClosed(): void
    {
        $resource = fopen('php://memory', 'r');
        self::assertIsResource($resource);
        $hash = Values::hash($resource);
        fclose($resource);

        self::assertSame($hash, Values::hash($resource));
    }

    public function testAnItemOfAnArrayIsHashedByItsValue(): void
    {
        self::assertSame(Values::hash([new Code('a'), 1]), Values::hash([new Code('A'), 1]));
    }

    #[DataProvider('provideUnhashableValues')]
    public function testAnEquableValueWithoutHashIsRejected(mixed $value): void
    {
        $this->expectException(UnhashableException::class);
        $this->expectExceptionMessage(
            'Unable to hash "Par\Comparison\Tests\OnlyEquable": it defines its own equality, so it must implement '
            . '"Par\Comparison\Hashable"'
        );

        Values::hash($value);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideUnhashableValues(): iterable
    {
        yield 'object' => [new OnlyEquable('2027-01-01')];
        yield 'item of a nested array' => [[1, [new OnlyEquable('2027-01-01')]]];
    }
}

enum Suit
{
    case Hearts;
}

enum Color: string
{
    case Hearts = 'hearts';
}

/**
 * Equal regardless of case, so the hash must ignore case too.
 *
 * @implements Hashable<Code>
 */
final readonly class Code implements Hashable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && strtolower($this->value) === strtolower($other->value);
    }

    public function hash(): string
    {
        return strtolower($this->value);
    }
}

/**
 * Also a date-time, to show that custom equality takes precedence.
 */
final class OnlyEquable extends DateTimeImmutable implements Equable
{
    public function equals(?Equable $other): bool
    {
        return $other instanceof self;
    }
}
