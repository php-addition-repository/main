<?php

declare(strict_types=1);

namespace Par\Comparison;

use Closure;
use DateTimeInterface;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Ordering\ClosureComparator;
use Stringable;

use function is_float;
use function is_int;
use function is_nan;
use function is_string;
use function strcmp;
use function strnatcasecmp;
use function strnatcmp;

/**
 * Creates comparators, and determines which of two values comes first.
 *
 * The comparators never convert a value to another type to compare it.
 */
final class Comparators
{
    private function __construct()
    {
    }

    /**
     * Compares integers. Any other value causes an {@see IncomparableException}.
     *
     * @return Comparator<int>
     */
    public static function integers(): Comparator
    {
        return new ClosureComparator(
            static fn (mixed $value, mixed $otherValue): int => is_int($value) && is_int($otherValue)
                ? $value <=> $otherValue
                : throw IncomparableException::fromValues($value, $otherValue, ': both values must be an integer')
        );
    }

    /**
     * Compares floats. Any other value, and `NAN`, causes an {@see IncomparableException}.
     *
     * @return Comparator<float>
     */
    public static function floats(): Comparator
    {
        return new ClosureComparator(
            static fn (mixed $value, mixed $otherValue): int => is_float($value) && is_float($otherValue)
                ? self::compareNumbers($value, $otherValue)
                : throw IncomparableException::fromValues($value, $otherValue, ': both values must be a float')
        );
    }

    /**
     * Compares strings and {@see Stringable} objects as text, byte by byte. Uppercase letters come before lowercase
     * letters, and "10" before "9". Any other value causes an {@see IncomparableException}.
     *
     * @return Comparator<string|Stringable>
     */
    public static function strings(): Comparator
    {
        return self::text(strcmp(...));
    }

    /**
     * Compares strings and {@see Stringable} objects in natural order, ignoring case: "img2" comes before "IMG10". Any
     * other value causes an {@see IncomparableException}.
     *
     * @return Comparator<string|Stringable>
     */
    public static function naturalOrder(): Comparator
    {
        return self::text(strnatcasecmp(...));
    }

    /**
     * Compares strings and {@see Stringable} objects in natural order, where uppercase letters come before lowercase
     * letters: "IMG10" comes before "img2". Any other value causes an {@see IncomparableException}.
     *
     * @return Comparator<string|Stringable>
     */
    public static function naturalCaseSensitiveOrder(): Comparator
    {
        return self::text(strnatcmp(...));
    }

    /**
     * Compares values of the same kind:
     *
     * - Two {@see Comparable} objects with `$value->compare($otherValue)`.
     * - Two numbers, which can be an integer and a float. `NAN` is not supported.
     * - Two strings as text, like {@see self::strings()}.
     * - Two date-times by their moment in time, including microseconds.
     *
     * All other combinations cause an {@see IncomparableException}.
     *
     * @return Comparator<mixed>
     */
    public static function values(): Comparator
    {
        return new ClosureComparator(
            static fn (mixed $value, mixed $otherValue): int|Order => match (true) {
                $value instanceof Comparable && $otherValue instanceof Comparable => $value->compare($otherValue),
                (is_int($value) || is_float($value)) && (is_int($otherValue) || is_float($otherValue))
                    => self::compareNumbers($value, $otherValue),
                is_string($value) && is_string($otherValue) => strcmp($value, $otherValue),
                $value instanceof DateTimeInterface && $otherValue instanceof DateTimeInterface
                    => $value <=> $otherValue,
                default => throw IncomparableException::fromValues($value, $otherValue),
            }
        );
    }

    /**
     * Creates a comparator from a closure. The closure returns an {@see Order}, or an integer like the callback of
     * `usort()`: negative when the first value comes before the other value, positive when it comes after, and zero when
     * they have the same position.
     *
     * @template TValue
     *
     * @param Closure(TValue, TValue): (int|Order) $callback
     *
     * @return Comparator<TValue>
     */
    public static function with(Closure $callback): Comparator
    {
        return new ClosureComparator($callback);
    }

    /**
     * Places null before all other values, which the given comparator compares. Two nulls have the same position.
     *
     * Reversing the result also moves null to the other side. Reverse the given comparator to prevent that.
     *
     * @template TValue
     *
     * @param Comparator<TValue> $comparator
     *
     * @return Comparator<TValue|null>
     */
    public static function nullsFirst(Comparator $comparator): Comparator
    {
        return self::withNulls(Order::Lesser, $comparator);
    }

    /**
     * Places null after all other values, which the given comparator compares. Two nulls have the same position.
     *
     * Reversing the result also moves null to the other side. Reverse the given comparator to prevent that.
     *
     * @template TValue
     *
     * @param Comparator<TValue> $comparator
     *
     * @return Comparator<TValue|null>
     */
    public static function nullsLast(Comparator $comparator): Comparator
    {
        return self::withNulls(Order::Greater, $comparator);
    }

    /**
     * Determines whether the value comes before the other value.
     *
     * @template TValue
     *
     * @param TValue $value
     * @param TValue $otherValue
     * @param Comparator<TValue>|null $comparator {@see self::values()} when null
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public static function comesBefore(mixed $value, mixed $otherValue, ?Comparator $comparator = null): bool
    {
        return ($comparator ?? self::values())->compare($value, $otherValue) === Order::Lesser;
    }

    /**
     * Determines whether the value comes before the other value or has the same position.
     *
     * @template TValue
     *
     * @param TValue $value
     * @param TValue $otherValue
     * @param Comparator<TValue>|null $comparator {@see self::values()} when null
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public static function comesBeforeOrEquals(mixed $value, mixed $otherValue, ?Comparator $comparator = null): bool
    {
        return !self::comesAfter($value, $otherValue, $comparator);
    }

    /**
     * Determines whether the value comes after the other value.
     *
     * @template TValue
     *
     * @param TValue $value
     * @param TValue $otherValue
     * @param Comparator<TValue>|null $comparator {@see self::values()} when null
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public static function comesAfter(mixed $value, mixed $otherValue, ?Comparator $comparator = null): bool
    {
        return ($comparator ?? self::values())->compare($value, $otherValue) === Order::Greater;
    }

    /**
     * Determines whether the value comes after the other value or has the same position.
     *
     * @template TValue
     *
     * @param TValue $value
     * @param TValue $otherValue
     * @param Comparator<TValue>|null $comparator {@see self::values()} when null
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public static function comesAfterOrEquals(mixed $value, mixed $otherValue, ?Comparator $comparator = null): bool
    {
        return !self::comesBefore($value, $otherValue, $comparator);
    }

    /**
     * @template TValue
     *
     * @param Order $nullOrder the order of null compared with any other value
     * @param Comparator<TValue> $comparator
     *
     * @return Comparator<TValue|null>
     */
    private static function withNulls(Order $nullOrder, Comparator $comparator): Comparator
    {
        return new ClosureComparator(
            static fn (mixed $value, mixed $otherValue): Order => match (true) {
                $value === null && $otherValue === null => Order::Equal,
                $value === null => $nullOrder,
                $otherValue === null => $nullOrder->invert(),
                default => $comparator->compare($value, $otherValue),
            }
        );
    }

    private static function compareNumbers(int|float $value, int|float $otherValue): int
    {
        if (is_nan((float) $value) || is_nan((float) $otherValue)) {
            throw IncomparableException::fromValues($value, $otherValue, ': NAN has no order');
        }

        return $value <=> $otherValue;
    }

    /**
     * @param Closure(string, string): int $compare
     *
     * @return Comparator<string|Stringable>
     */
    private static function text(Closure $compare): Comparator
    {
        $isText = static fn (mixed $value): bool => is_string($value) || $value instanceof Stringable;

        return new ClosureComparator(
            static fn (mixed $value, mixed $otherValue): int => $isText($value) && $isText($otherValue)
                ? $compare((string) $value, (string) $otherValue)
                : throw IncomparableException::fromValues(
                    $value,
                    $otherValue,
                    ': both values must be a string or Stringable'
                )
        );
    }
}
