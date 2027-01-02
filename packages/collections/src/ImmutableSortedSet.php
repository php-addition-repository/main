<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\IncomparableException;

/**
 * A sorted set that always has the same elements.
 *
 * @template-covariant E
 *
 * @extends SortedSet<E>
 * @extends ImmutableSet<E>
 */
interface ImmutableSortedSet extends SortedSet, ImmutableSet
{
    /**
     * Returns a set with the element added to its position, unless there is an equal one. The existing element is kept then.
     *
     * @template T
     *
     * @param T $element
     *
     * @return ImmutableSortedSet<E|T>
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function with(mixed $element): ImmutableSortedSet;

    /**
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return ImmutableSortedSet<E|T>
     *
     * @throws IncomparableException when an element cannot be compared with the others
     */
    public function withAll(iterable $elements): ImmutableSortedSet;

    /**
     * @return ImmutableSortedSet<E>
     */
    public function without(mixed $element): ImmutableSortedSet;

    /**
     * @param iterable<mixed> $elements
     *
     * @return ImmutableSortedSet<E>
     */
    public function withoutAll(iterable $elements): ImmutableSortedSet;

    /**
     * @return MutableSortedSet<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned set is a new one that nobody else uses)
     */
    public function toMutable(): MutableSortedSet;
}
