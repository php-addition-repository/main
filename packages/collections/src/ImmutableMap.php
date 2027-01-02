<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Hashable;

/**
 * A map that always has the same entries. The keys and values themselves can still change when they are mutable objects.
 *
 * Each method that returns a changed map copies all entries. Use {@see self::toMutable()} to make many changes.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends Map<K, V>
 * @extends Hashable<Map<mixed, mixed>>
 */
interface ImmutableMap extends Map, Hashable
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
     * @return ImmutableMap<K|TKey, V|TValue>
     */
    public function with(mixed $key, mixed $value): ImmutableMap;

    /**
     * Returns a map in which each of the given keys has its given value.
     *
     * @template TKey
     * @template TValue
     *
     * @param iterable<TKey, TValue> $entries
     *
     * @return ImmutableMap<K|TKey, V|TValue>
     */
    public function withAll(iterable $entries): ImmutableMap;

    /**
     * Returns a map without the key and its value.
     *
     * @return ImmutableMap<K, V>
     */
    public function without(mixed $key): ImmutableMap;

    /**
     * @return ImmutableSet<K>
     */
    public function keySet(): ImmutableSet;

    /**
     * @return ImmutableSequence<V>
     */
    public function values(): ImmutableSequence;

    /**
     * @return ImmutableSequence<Entry<K, V>>
     */
    public function entries(): ImmutableSequence;

    /**
     * Returns a mutable map with the same entries. Changes to it do not affect this map.
     *
     * @return MutableMap<K, V>
     *
     * @phpstan-ignore generics.variance, generics.variance (safe, because the returned map is a new one that nobody else uses)
     */
    public function toMutable(): MutableMap;
}
