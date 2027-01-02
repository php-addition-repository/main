<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Exception\IncomparableException;

/**
 * A sorted set that can be changed.
 *
 * @template E
 *
 * @extends SortedSet<E>
 * @extends MutableSet<E>
 */
interface MutableSortedSet extends SortedSet, MutableSet
{
    /**
     * Adds an element to its position, unless there is an equal one. The existing element is kept then.
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function add(mixed $element): bool;

    /**
     * Removes the first element and returns it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function removeFirst(): mixed;

    /**
     * Removes the last element and returns it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function removeLast(): mixed;

    /**
     * @return ImmutableSortedSet<E>
     */
    public function toImmutable(): ImmutableSortedSet;
}
