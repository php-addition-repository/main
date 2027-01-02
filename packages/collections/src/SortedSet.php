<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Values;
use Par\Types\Optional;

/**
 * A set that always reads its elements in the order of a comparator.
 *
 * The comparator only decides the position. {@see Values::equals()} decides whether an element is already there, so
 * different elements can have the same position, and keep the order in which they were added. Equal elements must have the
 * same position, otherwise the set does not find them. The position of an element must not change while it is in the set.
 *
 * An element does not need a hash. Like every set, it is equal to another set with equal elements, in any order.
 *
 * @template-covariant E
 *
 * @extends Set<E>
 */
interface SortedSet extends Set
{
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
     * Returns the last element before the position of the given one. It is empty when there is none, or when it is `null`.
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function lower(mixed $element): Optional;

    /**
     * Returns the last element at or before the position of the given one. It is empty when there is none, or when it is
     * `null`.
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function floor(mixed $element): Optional;

    /**
     * Returns the first element at or after the position of the given one. It is empty when there is none, or when it is
     * `null`.
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function ceiling(mixed $element): Optional;

    /**
     * Returns the first element after the position of the given one. It is empty when there is none, or when it is `null`.
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function higher(mixed $element): Optional;

    /**
     * Returns a new set with the elements before the position of the given one.
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function headSet(mixed $to): static;

    /**
     * Returns a new set with the elements at or after the position of the given one.
     *
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function tailSet(mixed $from): static;

    /**
     * Returns a new set with the elements from the position of one element up to, but not including, that of another.
     *
     * @throws IncomparableException when an element cannot be compared with the others
     */
    public function subSet(mixed $from, mixed $to): static;

    /**
     * Returns a new set with the same elements in the opposite order.
     */
    public function reversed(): static;
}
