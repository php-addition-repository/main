<?php

declare(strict_types=1);

namespace Par\Comparison\Tests;

use ArrayObject;
use Closure;
use DateTime;
use DateTimeImmutable;
use Par\Comparison\Comparable;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use Par\Comparison\Ordering\ClosureComparator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use TypeError;

#[CoversClass(Comparators::class)]
#[CoversClass(ClosureComparator::class)]
final class ComparatorsTest extends TestCase
{
    /**
     * @param Comparator<mixed> $comparator
     */
    #[DataProvider('provideOrderedValues')]
    public function testCompareAndItsReverse(
        Comparator $comparator,
        mixed $value,
        mixed $otherValue,
        Order $expected,
    ): void {
        self::assertSame($expected, $comparator->compare($value, $otherValue));
        self::assertSame($expected->invert(), $comparator->compare($otherValue, $value));
        self::assertSame($expected->value, $comparator($value, $otherValue));

        self::assertSame($expected->invert(), $comparator->reversed()->compare($value, $otherValue));
        self::assertSame($expected, $comparator->reversed()->reversed()->compare($value, $otherValue));
    }

    /**
     * @return iterable<string, array{Comparator<never>, mixed, mixed, Order}>
     */
    public static function provideOrderedValues(): iterable
    {
        yield 'integers' => [Comparators::integers(), 9, 10, Order::Lesser];
        yield 'same integers' => [Comparators::integers(), 1, 1, Order::Equal];

        yield 'floats' => [Comparators::floats(), 1.5, 1.25, Order::Greater];
        yield 'infinity' => [Comparators::floats(), -INF, INF, Order::Lesser];

        yield 'strings' => [Comparators::strings(), 'apple', 'pear', Order::Lesser];
        yield 'strings with case' => [Comparators::strings(), 'a', 'B', Order::Greater];
        yield 'numeric strings' => [Comparators::strings(), '10', '9', Order::Lesser];
        yield 'strings with the same numeric value' => [Comparators::strings(), '1e1', '10', Order::Greater];
        yield 'string and stringable' => [Comparators::strings(), 'a', self::stringable('b'), Order::Lesser];
        yield 'same stringables' => [Comparators::strings(), self::stringable('a'), self::stringable('a'), Order::Equal];

        yield 'natural order' => [Comparators::naturalOrder(), 'img2', 'IMG10', Order::Lesser];
        yield 'natural order without case' => [Comparators::naturalOrder(), 'img2', 'IMG2', Order::Equal];
        yield 'natural order with case' => [Comparators::naturalCaseSensitiveOrder(), 'img2', 'IMG10', Order::Greater];
        yield 'natural order with the same case' => [
            Comparators::naturalCaseSensitiveOrder(),
            'img2',
            'img10',
            Order::Lesser,
        ];

        yield 'comparable values' => [Comparators::values(), new Rank(1), new Rank(2), Order::Lesser];
        yield 'integer values' => [Comparators::values(), 2, 1, Order::Greater];
        yield 'integer and float values' => [Comparators::values(), 1, 1.5, Order::Lesser];
        yield 'string values' => [Comparators::values(), '10', '9', Order::Lesser];
        yield 'date-times' => [
            Comparators::values(),
            new DateTimeImmutable('2027-01-01 12:00:00.000001 UTC'),
            new DateTimeImmutable('2027-01-01 12:00:00.000002 UTC'),
            Order::Lesser,
        ];
        yield 'the same moment in other classes and timezones' => [
            Comparators::values(),
            new DateTimeImmutable('2027-01-01 12:00 UTC'),
            new DateTime('2027-01-01 13:00 Europe/Amsterdam'),
            Order::Equal,
        ];

        $nullsFirst = Comparators::nullsFirst(Comparators::integers());
        $nullsLast = Comparators::nullsLast(Comparators::integers());

        yield 'null first' => [$nullsFirst, null, -1, Order::Lesser];
        yield 'null last' => [$nullsLast, null, -1, Order::Greater];
        yield 'two nulls first' => [$nullsFirst, null, null, Order::Equal];
        yield 'two nulls last' => [$nullsLast, null, null, Order::Equal];
        yield 'no nulls, with nulls first' => [$nullsFirst, 1, 2, Order::Lesser];
        yield 'no nulls, with nulls last' => [$nullsLast, 1, 2, Order::Lesser];

        yield 'callback with an order' => [Comparators::with(fn (): Order => Order::Equal), 1, 2, Order::Equal];
        yield 'callback with any integer' => [
            Comparators::with(fn (int $a, int $b): int => $a - $b),
            10,
            1,
            Order::Greater,
        ];
    }

    /**
     * @param Comparator<mixed> $comparator
     */
    #[DataProvider('provideIncomparableValues')]
    public function testUnsupportedValuesAreRejected(Comparator $comparator, mixed $value, mixed $otherValue): void
    {
        foreach ([[$value, $otherValue], [$otherValue, $value]] as [$first, $second]) {
            try {
                $comparator->compare($first, $second);
                self::fail('The values were compared.');
            } catch (IncomparableException $exception) {
                self::assertStringStartsWith('Unable to compare ', $exception->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{Comparator<never>, mixed, mixed}>
     */
    public static function provideIncomparableValues(): iterable
    {
        yield 'integer and numeric string' => [Comparators::integers(), 1, '1'];
        yield 'integer and float' => [Comparators::integers(), 1, 1.0];
        yield 'float and integer' => [Comparators::floats(), 1.0, 1];
        yield 'float and NAN' => [Comparators::floats(), 1.0, NAN];
        yield 'string and integer' => [Comparators::strings(), '1', 1];
        yield 'string and null' => [Comparators::strings(), '', null];
        yield 'natural order and integer' => [Comparators::naturalOrder(), '1', 1];
        yield 'case-sensitive natural order and integer' => [Comparators::naturalCaseSensitiveOrder(), '1', 1];

        yield 'values of mixed types' => [Comparators::values(), 1, '1'];
        yield 'values with NAN' => [Comparators::values(), 1, NAN];
        yield 'null and false' => [Comparators::values(), null, false];
        yield 'two nulls' => [Comparators::values(), null, null];
        yield 'booleans' => [Comparators::values(), true, false];
        yield 'arrays' => [Comparators::values(), [1], [2]];
        yield 'objects' => [Comparators::values(), new stdClass(), new ArrayObject()];
        yield 'nulls first with an unsupported value' => [Comparators::nullsFirst(Comparators::integers()), 1, '1'];
        yield 'nulls last with an unsupported value' => [Comparators::nullsLast(Comparators::integers()), 1, '1'];
        yield 'comparable and integer' => [Comparators::values(), new Rank(1), 1];
        yield 'incompatible comparables' => [Comparators::values(), new Rank(1), new Unranked()];
    }

    public function testTheExceptionExplainsTheExpectedType(): void
    {
        $this->expectExceptionObject(
            new IncomparableException('Unable to compare "int" and "null": both values must be an integer')
        );

        /** @var Comparator<mixed> $comparator */
        $comparator = Comparators::integers();
        $comparator->compare(1, null);
    }

    public function testACallbackCannotReturnABoolean(): void
    {
        $this->expectException(TypeError::class);

        Comparators::with(self::untyped(fn (int $a, int $b): bool => $a > $b))->compare(1, 2);
    }

    #[DataProvider('provideCombinedOrders')]
    public function testThenOnlyUsesTheNextComparatorForTies(Order $first, Order $next, Order $expected): void
    {
        $nextCalls = 0;
        $comparator = Comparators::with(fn (): Order => $first)->then(
            Comparators::with(function () use ($next, &$nextCalls): Order {
                $nextCalls++;

                return $next;
            })
        );

        self::assertSame($expected, $comparator->compare(1, 2));
        self::assertSame($first === Order::Equal ? 1 : 0, $nextCalls);
    }

    /**
     * @return iterable<string, array{Order, Order, Order}>
     */
    public static function provideCombinedOrders(): iterable
    {
        foreach (Order::cases() as $first) {
            foreach (Order::cases() as $next) {
                yield "{$first->name} then {$next->name}" => [$first, $next, $first === Order::Equal ? $next : $first];
            }
        }
    }

    public function testSortingOnSeveralLevels(): void
    {
        $byLetter = Comparators::strings()->using(fn (string $item): string => $item[0]);
        $byNumber = Comparators::integers()->using(fn (string $item): int => (int) $item[1]);

        self::assertSame(['a1', 'a2', 'b1', 'b2'], self::sort($byLetter->then($byNumber)));
        self::assertSame(['a2', 'a1', 'b2', 'b1'], self::sort($byLetter->then($byNumber->reversed())));
        self::assertSame(['b2', 'b1', 'a2', 'a1'], self::sort($byLetter->then($byNumber)->reversed()));
        self::assertSame(['a1', 'b1', 'a2', 'b2'], self::sort($byNumber->then($byLetter)));

        // The original comparators are unchanged, and ties keep their original order.
        self::assertSame(['a2', 'a1', 'b1', 'b2'], self::sort($byLetter));
    }

    public function testSortingWithNulls(): void
    {
        $sort = static function (Comparator $comparator): array {
            $items = [2, null, 3, 1, null];
            usort($items, $comparator);

            return $items;
        };
        $integers = Comparators::integers();

        self::assertSame([null, null, 1, 2, 3], $sort(Comparators::nullsFirst($integers)));
        self::assertSame([1, 2, 3, null, null], $sort(Comparators::nullsLast($integers)));
        self::assertSame([3, 2, 1, null, null], $sort(Comparators::nullsLast($integers->reversed())));
        self::assertSame([null, null, 3, 2, 1], $sort(Comparators::nullsLast($integers)->reversed()));
    }

    public function testComparatorsWorkWithTheSortFunctionsOfPhp(): void
    {
        $values = ['x' => 2, 'y' => 1];

        uasort($values, Comparators::integers());
        self::assertSame(['y' => 1, 'x' => 2], $values);

        uksort($values, Comparators::strings());
        self::assertSame(['x' => 2, 'y' => 1], $values);
    }

    #[DataProvider('providePositions')]
    public function testPositions(int $value, int $otherValue, bool $before, bool $after): void
    {
        self::assertSame($before, Comparators::comesBefore($value, $otherValue));
        self::assertSame(!$after, Comparators::comesBeforeOrEquals($value, $otherValue));
        self::assertSame($after, Comparators::comesAfter($value, $otherValue));
        self::assertSame(!$before, Comparators::comesAfterOrEquals($value, $otherValue));

        $reversed = Comparators::integers()->reversed();

        self::assertSame($after, Comparators::comesBefore($value, $otherValue, $reversed));
        self::assertSame(!$before, Comparators::comesBeforeOrEquals($value, $otherValue, $reversed));
        self::assertSame($before, Comparators::comesAfter($value, $otherValue, $reversed));
        self::assertSame(!$after, Comparators::comesAfterOrEquals($value, $otherValue, $reversed));
    }

    /**
     * @return iterable<string, array{int, int, bool, bool}>
     */
    public static function providePositions(): iterable
    {
        yield 'before' => [1, 2, true, false];
        yield 'equal' => [1, 1, false, false];
        yield 'after' => [2, 1, false, true];
    }

    /**
     * @param Comparator<string> $comparator
     *
     * @return list<string>
     */
    private static function sort(Comparator $comparator): array
    {
        $items = ['a2', 'b1', 'a1', 'b2'];
        usort($items, $comparator);

        return $items;
    }

    /**
     * Hides the type of a closure, to test a mistake that PHPStan reports.
     *
     * @return Closure(int, int): int
     */
    private static function untyped(mixed $closure): Closure
    {
        return $closure;
    }

    private static function stringable(string $text): Stringable
    {
        return new class ($text) implements Stringable {
            public function __construct(private readonly string $text)
            {
            }

            public function __toString(): string
            {
                return $this->text;
            }
        };
    }
}

final readonly class Rank implements Comparable
{
    public function __construct(private int $number)
    {
    }

    public function compare(Comparable $other): Order
    {
        if (!$other instanceof self) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->number <=> $other->number);
    }
}

final class Unranked implements Comparable
{
    public function compare(Comparable $other): Order
    {
        throw IncomparableException::fromValues($this, $other);
    }
}
