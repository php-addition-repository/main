<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;

/**
 * A collection from which elements are taken one by one. The implementation decides which element is the first.
 *
 * The elements are read in the order in which they would be removed. Two queues are equal when they are of the same kind
 * and have equal elements in the same order. Queues of different kinds are never equal, because they order new elements
 * differently.
 *
 * @template E
 *
 * @extends MutableCollection<E>
 */
interface Queue extends MutableCollection
{
    /**
     * Returns the first element, without removing it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function getFirst(): mixed;

    /**
     * Returns the first element, without removing it.
     *
     * @return E|null null when there are no elements. Use {@see self::isEmpty()} when an element can be null too.
     */
    public function peek(): mixed;

    /**
     * Removes the first element and returns it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function removeFirst(): mixed;

    /**
     * Removes the first element and returns it.
     *
     * @return E|null null when there are no elements. Use {@see self::isEmpty()} when an element can be null too.
     */
    public function poll(): mixed;

    /**
     * Returns an immutable sequence with the elements in the order of the queue. Later changes to the queue do not affect
     * it.
     *
     * @return ImmutableSequence<E>
     */
    public function toImmutable(): ImmutableSequence;
}
