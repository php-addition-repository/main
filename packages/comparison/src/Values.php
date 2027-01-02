<?php

declare(strict_types=1);

namespace Par\Comparison;

use DateTimeInterface;
use Par\Comparison\Equality\DateTimeStrategy;
use Par\Comparison\Equality\EqualityStrategy;
use Par\Comparison\Equality\EquableStrategy;
use Par\Comparison\Equality\IdentityStrategy;
use Par\Comparison\Exception\UnhashableException;
use UnitEnum;

use function bin2hex;
use function get_resource_id;
use function hash;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function pack;
use function spl_object_id;
use function strlen;

/**
 * Determines equality between values of any type, and hashes that match it.
 */
final class Values
{
    /**
     * @var non-empty-list<EqualityStrategy>|null
     */
    private static ?array $strategies = null;

    private function __construct()
    {
    }

    /**
     * Determines whether two values are equal.
     *
     * - Identical values (`===`) are always equal.
     * - Two {@see Equable} values are equal when `$value->equals($otherValue)` returns true. Custom equality must be
     *   symmetric, otherwise the result depends on the order of the arguments.
     * - Two date-times are equal when their concrete class, timezone and moment in time, including microseconds, are the
     *   same.
     * - All other values are unequal.
     *
     * @template TOther
     *
     * @param TOther $otherValue
     *
     * @phpstan-assert-if-true =(TOther is Equable ? template-type<TOther, Equable, 'TEqual'> : (TOther is object ? object : TOther)) $value
     */
    public static function equals(mixed $value, mixed $otherValue): bool
    {
        foreach (self::strategies() as $strategy) {
            $equal = $strategy->equals($value, $otherValue);

            if ($equal !== null) {
                return $equal;
            }
        }

        return false;
    }

    /**
     * Determines whether the value equals at least one item. Iteration stops at the first match.
     *
     * @template TOther
     *
     * @param iterable<TOther> $otherValues
     *
     * @return bool false when there are no items
     *
     * @phpstan-assert-if-true =(TOther is Equable ? template-type<TOther, Equable, 'TEqual'> : (TOther is object ? object : TOther)) $value
     */
    public static function equalsAnyIn(mixed $value, iterable $otherValues): bool
    {
        foreach ($otherValues as $otherValue) {
            if (self::equals($value, $otherValue)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether the value equals at least one of the other values.
     *
     * @template TOther
     *
     * @param TOther ...$otherValues
     *
     * @return bool false when there are no other values
     *
     * @phpstan-assert-if-true =(TOther is Equable ? template-type<TOther, Equable, 'TEqual'> : (TOther is object ? object : TOther)) $value
     */
    public static function equalsAnyOf(mixed $value, mixed ...$otherValues): bool
    {
        return self::equalsAnyIn($value, $otherValues);
    }

    /**
     * Determines whether the value equals none of the items. Iteration stops at the first match.
     *
     * @template TOther
     *
     * @param iterable<TOther> $otherValues
     *
     * @return bool true when there are no items
     *
     * @phpstan-assert-if-false =(TOther is Equable ? template-type<TOther, Equable, 'TEqual'> : (TOther is object ? object : TOther)) $value
     */
    public static function equalsNoneIn(mixed $value, iterable $otherValues): bool
    {
        return !self::equalsAnyIn($value, $otherValues);
    }

    /**
     * Determines whether the value equals none of the other values.
     *
     * @template TOther
     *
     * @param TOther ...$otherValues
     *
     * @return bool true when there are no other values
     *
     * @phpstan-assert-if-false =(TOther is Equable ? template-type<TOther, Equable, 'TEqual'> : (TOther is object ? object : TOther)) $value
     */
    public static function equalsNoneOf(mixed $value, mixed ...$otherValues): bool
    {
        return self::equalsNoneIn($value, $otherValues);
    }

    /**
     * Returns a hash of the value. Values that are equal according to {@see self::equals()} have the same hash.
     *
     * Different values can have the same hash, so equal hashes do not mean that the values are equal.
     *
     * - A {@see Hashable} value provides its own hash.
     * - The hash of a scalar, null, an enum case or a date-time is the same in every process.
     * - The hash of an array depends on its keys, the hashes of its items and their order.
     * - The hash of any other object or a resource is its identity. It is only valid while the value exists, and can be
     *   different in another process.
     *
     * @throws UnhashableException when the value, or an item of an array, is equable but not hashable
     */
    public static function hash(mixed $value): int|string
    {
        return match (true) {
            is_int($value), is_string($value) => $value,
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            // Zero and negative zero are equal, but have different bytes.
            is_float($value) => 'float ' . bin2hex(pack('E', $value === 0.0 ? 0.0 : $value)),
            is_array($value) => self::hashArray($value),
            $value instanceof Hashable => $value->hash(),
            $value instanceof Equable => throw UnhashableException::fromEquable($value),
            $value instanceof UnitEnum => $value::class . '::' . $value->name,
            $value instanceof DateTimeInterface => DateTimeStrategy::describe($value),
            is_object($value) => spl_object_id($value),
            // Only a resource is left. It can be closed, and is_resource() returns false then.
            default => get_resource_id($value),
        };
    }

    /**
     * @param array<mixed> $values
     */
    private static function hashArray(array $values): string
    {
        $parts = '';

        foreach ($values as $key => $value) {
            foreach ([$key, self::hash($value)] as $part) {
                // The type and length keep ['ab', 'c'] apart from ['a', 'bc'], and 1 from '1'.
                $parts .= is_int($part) ? "i$part;" : 's' . strlen($part) . ":$part;";
            }
        }

        return 'array ' . hash('xxh128', $parts);
    }

    /**
     * The first strategy that applies decides, so the order matters.
     *
     * @return non-empty-list<EqualityStrategy>
     */
    private static function strategies(): array
    {
        return self::$strategies ??= [
            new IdentityStrategy(),
            new EquableStrategy(),
            new DateTimeStrategy(),
        ];
    }
}
