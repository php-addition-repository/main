<?php

declare(strict_types=1);

namespace Par\Collections;

use Countable;
use IteratorAggregate;
use Par\Collections\Exception\KeyNotFoundException;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

/**
 * Keys that each have a value, which can be read. Every key occurs once, and can have any type.
 *
 * This interface does not promise that the entries stay the same, because a {@see MutableMap} is a map too. Ask for an
 * {@see ImmutableMap} when that matters.
 *
 * Keys are compared with {@see Values::equals()}. {@see HashMap} and {@see ImmutableHashMap} find them with
 * {@see Values::hash()}. A key that defines its own equality must be {@see Hashable} there, otherwise every method that
 * receives it throws an {@see UnhashableException}. The hash of a key must not change while it is in the map.
 *
 * Two maps are equal when they have equal keys with equal values, in any order.
 *
 * A `foreach` loop goes over the entries as they were when it started, so the map can be changed inside the loop.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends IteratorAggregate<K, V>
 * @extends Equable<Map<mixed, mixed>>
 */
interface Map extends Countable, Equable, IteratorAggregate
{
    /**
     * Returns the value of the key.
     *
     * @return V
     *
     * @throws KeyNotFoundException when the key does not exist
     */
    public function get(mixed $key): mixed;

    /**
     * Returns the value of the key, or the default when the key does not exist. A key with the value `null` exists.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return V|TDefault
     */
    public function getOrDefault(mixed $key, mixed $default): mixed;

    /**
     * Determines whether there is an equal key.
     */
    public function containsKey(mixed $key): bool;

    /**
     * Determines whether a key has an equal value. This compares the values one by one.
     */
    public function containsValue(mixed $value): bool;

    /**
     * Returns a new set with the keys.
     *
     * @return Set<K>
     */
    public function keySet(): Set;

    /**
     * Returns a new sequence with the values, in the order of their keys.
     *
     * @return Sequence<V>
     */
    public function values(): Sequence;

    /**
     * Returns a new sequence with the keys and their values.
     *
     * @return Sequence<Entry<K, V>>
     */
    public function entries(): Sequence;

    /**
     * Determines whether there are no entries.
     */
    public function isEmpty(): bool;
}
