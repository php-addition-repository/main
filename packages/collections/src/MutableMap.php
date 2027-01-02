<?php

declare(strict_types=1);

namespace Par\Collections;

/**
 * A map that can be changed.
 *
 * @template K
 * @template V
 *
 * @extends Map<K, V>
 */
interface MutableMap extends Map
{
    /**
     * Gives the key this value. When there is an equal key, that key stays where it is, and only its value is replaced.
     *
     * @param K $key
     * @param V $value
     */
    public function put(mixed $key, mixed $value): void;

    /**
     * Puts each of the given keys with its value.
     *
     * @param iterable<K, V> $entries
     */
    public function putAll(iterable $entries): void;

    /**
     * Gives the key this value, unless there is an equal key. A key with the value `null` exists.
     *
     * @param K $key
     * @param V $value
     *
     * @return bool Whether the map changed
     */
    public function putIfAbsent(mixed $key, mixed $value): bool;

    /**
     * Returns the value of the key. When the key does not exist, it first gets the value that the callback returns.
     *
     * @param K $key
     * @param callable(K): V $callback
     *
     * @return V
     */
    public function computeIfAbsent(mixed $key, callable $callback): mixed;

    /**
     * Removes the key and its value.
     *
     * @return bool Whether the map changed
     */
    public function remove(mixed $key): bool;

    /**
     * Removes all entries.
     */
    public function clear(): void;

    /**
     * @return MutableSet<K>
     */
    public function keySet(): MutableSet;

    /**
     * @return MutableSequence<V>
     */
    public function values(): MutableSequence;

    /**
     * @return MutableSequence<Entry<K, V>>
     */
    public function entries(): MutableSequence;

    /**
     * Returns an immutable map with the same entries. Later changes to this map do not affect it.
     *
     * @return ImmutableMap<K, V>
     */
    public function toImmutable(): ImmutableMap;
}
