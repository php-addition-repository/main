<?php

declare(strict_types=1);

namespace Par\Collections;

/**
 * A collection that can be changed.
 *
 * @template E
 *
 * @extends Collection<E>
 */
interface MutableCollection extends Collection
{
    /**
     * Adds an element.
     *
     * @param E $element
     *
     * @return bool Whether the collection changed
     */
    public function add(mixed $element): bool;

    /**
     * Adds each of the given elements.
     *
     * @param iterable<E> $elements
     *
     * @return bool Whether the collection changed
     */
    public function addAll(iterable $elements): bool;

    /**
     * Removes the first element that is equal to the given one.
     *
     * @return bool Whether the collection changed
     */
    public function remove(mixed $element): bool;

    /**
     * Removes every element that is equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     *
     * @return bool Whether the collection changed
     */
    public function removeAll(iterable $elements): bool;

    /**
     * Removes every element for which the predicate returns true.
     *
     * @param callable(E): bool $predicate
     *
     * @return bool Whether the collection changed
     */
    public function removeIf(callable $predicate): bool;

    /**
     * Removes every element that is not equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     *
     * @return bool Whether the collection changed
     */
    public function retainAll(iterable $elements): bool;

    /**
     * Removes all elements.
     */
    public function clear(): void;

    /**
     * Returns an immutable collection with the same elements. Later changes to this collection do not affect it.
     *
     * @return ImmutableCollection<E>
     */
    public function toImmutable(): ImmutableCollection;
}
