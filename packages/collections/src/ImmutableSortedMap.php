<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\IncomparableException;

/**
 * A sorted map that always has the same entries.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends SortedMap<K, V>
 * @extends ImmutableMap<K, V>
 */
interface ImmutableSortedMap extends SortedMap, ImmutableMap
{
    /**
     * Returns a map in which the key has this value. When there is an equal key, that key stays where it is, and only its
     * value is replaced.
     *
     * @template TKey
     * @template TValue
     *
     * @param TKey $key
     * @param TValue $value
     *
     * @return ImmutableSortedMap<K|TKey, V|TValue>
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function with(mixed $key, mixed $value): ImmutableSortedMap;

    /**
     * @template TKey
     * @template TValue
     *
     * @param iterable<TKey, TValue> $entries
     *
     * @return ImmutableSortedMap<K|TKey, V|TValue>
     *
     * @throws IncomparableException when a key cannot be compared with the others
     */
    public function withAll(iterable $entries): ImmutableSortedMap;

    /**
     * @return ImmutableSortedMap<K, V>
     */
    public function without(mixed $key): ImmutableSortedMap;

    /**
     * @return ImmutableSortedSet<K>
     */
    public function keySet(): ImmutableSortedSet;

    /**
     * @return ImmutableSequence<V>
     */
    public function values(): ImmutableSequence;

    /**
     * @return ImmutableSequence<Entry<K, V>>
     */
    public function entries(): ImmutableSequence;

    /**
     * @return MutableSortedMap<K, V>
     *
     * @phpstan-ignore generics.variance, generics.variance (safe, because the returned map is a new one that nobody else uses)
     */
    public function toMutable(): MutableSortedMap;
}
