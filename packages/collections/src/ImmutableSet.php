<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\UnhashableException;

/**
 * A set that always has the same elements.
 *
 * {@see self::withAll()} returns the union with the given elements, and {@see self::withoutAll()} the difference.
 *
 * @template-covariant E
 *
 * @extends Set<E>
 * @extends ImmutableCollection<E>
 */
interface ImmutableSet extends Set, ImmutableCollection
{
    /**
     * Returns a set with the element added, unless there is an equal one. The existing element is kept then.
     *
     * @template T
     *
     * @param T $element
     *
     * @return ImmutableSet<E|T>
     *
     * @throws UnhashableException when the set needs a hash, and the element is equable but not hashable
     */
    public function with(mixed $element): ImmutableSet;

    /**
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return ImmutableSet<E|T>
     */
    public function withAll(iterable $elements): ImmutableSet;

    /**
     * @return ImmutableSet<E>
     */
    public function without(mixed $element): ImmutableSet;

    /**
     * @param iterable<mixed> $elements
     *
     * @return ImmutableSet<E>
     */
    public function withoutAll(iterable $elements): ImmutableSet;

    /**
     * @return MutableSet<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned set is a new one that nobody else uses)
     */
    public function toMutable(): MutableSet;
}
