<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\IndexOutOfBoundsException;

/**
 * A collection with a fixed order, in which each element has an index. The first index is 0.
 *
 * Two sequences are equal when they have equal elements in the same order.
 *
 * @template-covariant E
 *
 * @extends Collection<E>
 */
interface Sequence extends Collection
{
    /**
     * Returns the element at the index.
     *
     * @return E
     *
     * @throws IndexOutOfBoundsException when the index does not exist
     */
    public function get(int $index): mixed;

    /**
     * Returns the first element.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function getFirst(): mixed;

    /**
     * Returns the last element.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function getLast(): mixed;

    /**
     * Returns the index of the first element that is equal to the given one.
     *
     * @return int|null null when there is no such element
     */
    public function indexOf(mixed $element): ?int;

    /**
     * Returns the index of the last element that is equal to the given one.
     *
     * @return int|null null when there is no such element
     */
    public function lastIndexOf(mixed $element): ?int;

    /**
     * Returns a new sequence with the elements from one index up to, but not including, another.
     *
     * @return Sequence<E>
     *
     * @throws IndexOutOfBoundsException when the range is not inside this sequence
     */
    public function subList(int $from, int $to): Sequence;

    /**
     * Returns a new sequence with the elements in reverse order.
     *
     * @return Sequence<E>
     */
    public function reversed(): Sequence;
}
