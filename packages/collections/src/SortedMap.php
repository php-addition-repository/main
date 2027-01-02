<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Values;
use Par\Types\Optional;

/**
 * A map that always reads its keys in the order of a comparator.
 *
 * The comparator only decides the position. {@see Values::equals()} decides whether a key is already there, so different
 * keys can have the same position, and keep the order in which they were added. Equal keys must have the same position,
 * otherwise the map does not find them. The position of a key must not change while it is in the map.
 *
 * A key does not need a hash. Like every map, it is equal to another map with equal keys and values, in any order.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends Map<K, V>
 */
interface SortedMap extends Map
{
    /**
     * Returns the first key with its value.
     *
     * @return Entry<K, V>
     *
     * @throws EmptyCollectionException when there are no entries
     */
    public function getFirstEntry(): Entry;

    /**
     * Returns the last key with its value.
     *
     * @return Entry<K, V>
     *
     * @throws EmptyCollectionException when there are no entries
     */
    public function getLastEntry(): Entry;

    /**
     * Returns the last key before the position of the given one, with its value. It is empty when there is none.
     *
     * @return Optional<Entry<K, V>>
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function lowerEntry(mixed $key): Optional;

    /**
     * Returns the last key at or before the position of the given one, with its value. It is empty when there is none.
     *
     * @return Optional<Entry<K, V>>
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function floorEntry(mixed $key): Optional;

    /**
     * Returns the first key at or after the position of the given one, with its value. It is empty when there is none.
     *
     * @return Optional<Entry<K, V>>
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function ceilingEntry(mixed $key): Optional;

    /**
     * Returns the first key after the position of the given one, with its value. It is empty when there is none.
     *
     * @return Optional<Entry<K, V>>
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function higherEntry(mixed $key): Optional;

    /**
     * Returns a new map with the keys before the position of the given one.
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function headMap(mixed $to): static;

    /**
     * Returns a new map with the keys at or after the position of the given one.
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function tailMap(mixed $from): static;

    /**
     * Returns a new map with the keys from the position of one key up to, but not including, that of another.
     *
     * @throws IncomparableException when a key cannot be compared with the others
     */
    public function subMap(mixed $from, mixed $to): static;

    /**
     * Returns a new map with the same entries in the opposite order.
     */
    public function reversed(): static;

    /**
     * Returns a new set with the keys, in the same order.
     *
     * @return SortedSet<K>
     */
    public function keySet(): SortedSet;
}
