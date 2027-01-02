<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;

/**
 * A sorted map that can be changed.
 *
 * @template K
 * @template V
 *
 * @extends SortedMap<K, V>
 * @extends MutableMap<K, V>
 */
interface MutableSortedMap extends SortedMap, MutableMap
{
    /**
     * Removes the first key and its value, and returns both.
     *
     * @return Entry<K, V>
     *
     * @throws EmptyCollectionException when there are no entries
     */
    public function removeFirstEntry(): Entry;

    /**
     * Removes the last key and its value, and returns both.
     *
     * @return Entry<K, V>
     *
     * @throws EmptyCollectionException when there are no entries
     */
    public function removeLastEntry(): Entry;

    /**
     * @return MutableSortedSet<K>
     */
    public function keySet(): MutableSortedSet;

    /**
     * @return MutableSequence<V>
     */
    public function values(): MutableSequence;

    /**
     * @return MutableSequence<Entry<K, V>>
     */
    public function entries(): MutableSequence;

    /**
     * @return ImmutableSortedMap<K, V>
     */
    public function toImmutable(): ImmutableSortedMap;
}
