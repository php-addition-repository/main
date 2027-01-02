<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\IndexOutOfBoundsException;
use Par\Comparison\Comparator;

/**
 * A sequence that can be changed. {@see self::add()} adds an element at the end.
 *
 * @template E
 *
 * @extends Sequence<E>
 * @extends MutableCollection<E>
 */
interface MutableSequence extends Sequence, MutableCollection
{
    /**
     * Replaces the element at the index.
     *
     * @param E $element
     *
     * @throws IndexOutOfBoundsException when the index does not exist
     */
    public function set(int $index, mixed $element): void;

    /**
     * Adds an element at the index, before the element that is there now. The number of elements is a valid index too, and
     * adds the element at the end.
     *
     * @param E $element
     *
     * @throws IndexOutOfBoundsException when the index is negative or greater than the number of elements
     */
    public function insert(int $index, mixed $element): void;

    /**
     * Removes the element at the index and returns it.
     *
     * @return E
     *
     * @throws IndexOutOfBoundsException when the index does not exist
     */
    public function removeAt(int $index): mixed;

    /**
     * Adds an element at the start.
     *
     * @param E $element
     */
    public function addFirst(mixed $element): void;

    /**
     * Adds an element at the end.
     *
     * @param E $element
     */
    public function addLast(mixed $element): void;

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
     * Sorts the elements. Elements with the same position according to the comparator keep their order.
     *
     * @param Comparator<E> $comparator
     */
    public function sort(Comparator $comparator): void;

    /**
     * @return MutableSequence<E>
     */
    public function subList(int $from, int $to): MutableSequence;

    /**
     * @return MutableSequence<E>
     */
    public function reversed(): MutableSequence;

    /**
     * @return ImmutableSequence<E>
     */
    public function toImmutable(): ImmutableSequence;
}
