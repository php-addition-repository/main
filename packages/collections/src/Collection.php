<?php

declare(strict_types=1);

namespace Par\Collections;

use Countable;
use IteratorAggregate;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Stream\Stream;

/**
 * A group of elements that can be read.
 *
 * This interface does not promise that the elements stay the same, because a {@see MutableCollection} is a collection
 * too. Ask for an {@see ImmutableCollection} when that matters.
 *
 * Elements are compared with {@see Values::equals()}. A `foreach` loop goes over the elements as they were when it
 * started, so the collection can be changed inside the loop.
 *
 * @template-covariant E
 *
 * @extends IteratorAggregate<int, E>
 * @extends Equable<Collection<mixed>>
 */
interface Collection extends Countable, Equable, IteratorAggregate
{
    /**
     * Determines whether an element is equal to the given one.
     */
    public function contains(mixed $element): bool;

    /**
     * Determines whether the collection contains each of the given elements.
     *
     * @param iterable<mixed> $elements
     *
     * @return bool true when no elements are given
     */
    public function containsAll(iterable $elements): bool;

    /**
     * Determines whether there are no elements.
     */
    public function isEmpty(): bool;

    /**
     * Returns a new stream of the elements, to filter, map or sort them in steps.
     *
     * The stream reads the collection when its result is requested, so elements that are added before that moment are
     * included.
     *
     * @return Stream<E>
     */
    public function stream(): Stream;

    /**
     * Returns the elements as an array.
     *
     * @return list<E>
     */
    public function toArray(): array;
}
