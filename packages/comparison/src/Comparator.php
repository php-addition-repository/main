<?php

declare(strict_types=1);

namespace Par\Comparison;

use Closure;
use Par\Comparison\Exception\IncomparableException;

/**
 * Determines the order of two values, separate from the values themselves.
 *
 * Create one with {@see Comparators}. Comparators are immutable: every method that changes the order returns a new one.
 *
 * @template-contravariant TValue
 */
interface Comparator
{
    /**
     * Compares two values and returns the order as an integer, so that a comparator can be passed to `usort()`,
     * `uasort()` and `uksort()`.
     *
     * @param TValue $value
     * @param TValue $otherValue
     *
     * @return int<-1, 1>
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public function __invoke(mixed $value, mixed $otherValue): int;

    /**
     * Compares two values. The result is `Order::Lesser` when the first value comes before the other value.
     *
     * `Order::Equal` only means that the values have the same position, not that they are equal.
     *
     * @param TValue $value
     * @param TValue $otherValue
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public function compare(mixed $value, mixed $otherValue): Order;

    /**
     * Returns a comparator with the reverse order.
     *
     * @return self<TValue>
     */
    public function reversed(): self;

    /**
     * Returns a comparator that uses the next comparator when this one considers two values to have the same position.
     *
     * @template TNext
     *
     * @param self<TNext> $nextComparator
     *
     * @return self<TValue&TNext>
     */
    public function then(self $nextComparator): self;

    /**
     * Returns a comparator that compares the values that the extractor takes from its items.
     *
     * @template TItem
     *
     * @param Closure(TItem): TValue $extractor
     *
     * @return self<TItem>
     */
    public function using(Closure $extractor): self;
}
