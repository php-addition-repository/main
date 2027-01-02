<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;

/**
 * A queue in which elements are added and removed at both ends. {@see self::add()} adds an element at the end.
 *
 * As a normal queue, use {@see self::addLast()} and {@see self::removeFirst()}. As a stack, use {@see self::addLast()} and
 * {@see self::removeLast()}.
 *
 * @template E
 *
 * @extends Queue<E>
 */
interface Deque extends Queue
{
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
     * Returns the last element, without removing it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function getLast(): mixed;

    /**
     * Returns the last element, without removing it.
     *
     * @return E|null null when there are no elements. Use {@see self::isEmpty()} when an element can be null too.
     */
    public function peekLast(): mixed;

    /**
     * Removes the last element and returns it.
     *
     * @return E
     *
     * @throws EmptyCollectionException when there are no elements
     */
    public function removeLast(): mixed;

    /**
     * Removes the last element and returns it.
     *
     * @return E|null null when there are no elements. Use {@see self::isEmpty()} when an element can be null too.
     */
    public function pollLast(): mixed;
}
