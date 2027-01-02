<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\UnhashableException;

/**
 * A set that can be changed.
 *
 * {@see self::addAll()}, {@see self::retainAll()} and {@see self::removeAll()} turn it into the union, the intersection or
 * the difference with the given elements.
 *
 * @template E
 *
 * @extends Set<E>
 * @extends MutableCollection<E>
 */
interface MutableSet extends Set, MutableCollection
{
    /**
     * Adds an element, unless there is an equal one. The existing element is kept then.
     *
     * @throws UnhashableException when the set needs a hash, and the element is equable but not hashable
     */
    public function add(mixed $element): bool;

    /**
     * @return ImmutableSet<E>
     */
    public function toImmutable(): ImmutableSet;
}
