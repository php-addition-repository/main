<?php

declare(strict_types=1);

namespace Par\Comparison;

use Par\Comparison\Equality\DateTimeStrategy;
use Par\Comparison\Equality\EqualityStrategy;
use Par\Comparison\Equality\EquableStrategy;
use Par\Comparison\Equality\IdentityStrategy;

/**
 * Determines equality between values of any type.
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
