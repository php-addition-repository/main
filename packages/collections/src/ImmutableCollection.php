<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Hashable;

/**
 * A collection that always has the same elements. The elements themselves can still change when they are mutable objects.
 *
 * Each method that returns a changed collection copies all elements. Use {@see self::toMutable()} to make many changes.
 *
 * @template-covariant E
 *
 * @extends Collection<E>
 * @extends Hashable<Collection<mixed>>
 */
interface ImmutableCollection extends Collection, Hashable
{
    /**
     * Returns a collection with the element added.
     *
     * @template T
     *
     * @param T $element
     *
     * @return ImmutableCollection<E|T>
     */
    public function with(mixed $element): ImmutableCollection;

    /**
     * Returns a collection with each of the given elements added.
     *
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return ImmutableCollection<E|T>
     */
    public function withAll(iterable $elements): ImmutableCollection;

    /**
     * Returns a collection without the first element that is equal to the given one.
     *
     * @return ImmutableCollection<E>
     */
    public function without(mixed $element): ImmutableCollection;

    /**
     * Returns a collection without the elements that are equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     *
     * @return ImmutableCollection<E>
     */
    public function withoutAll(iterable $elements): ImmutableCollection;

    /**
     * Returns a mutable collection with the same elements. Changes to it do not affect this collection.
     *
     * @return MutableCollection<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned collection is a new one that nobody else uses)
     */
    public function toMutable(): MutableCollection;
}
