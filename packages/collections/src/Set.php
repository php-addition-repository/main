<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

/**
 * A collection in which every element occurs once.
 *
 * Elements are compared with {@see Values::equals()}. {@see HashSet} and {@see ImmutableHashSet} find them with
 * {@see Values::hash()}, so an element that defines its own equality must be {@see Hashable} there. Its hash must not change
 * while it is in the set.
 *
 * Two sets are equal when they have equal elements, in any order.
 *
 * @template-covariant E
 *
 * @extends Collection<E>
 */
interface Set extends Collection
{
    /**
     * @throws UnhashableException when the set needs a hash, and the element is equable but not hashable
     */
    public function contains(mixed $element): bool;

    /**
     * @throws UnhashableException when the set needs a hash, and an element is equable but not hashable
     */
    public function containsAll(iterable $elements): bool;
}
