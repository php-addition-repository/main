<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;
use Ds\Seq;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;

use function count;
use function func_get_args;

/**
 * A sorted map that can be changed. It keeps its keys in a sorted array, unlike Java's `TreeMap`.
 *
 * @template K
 * @template V
 *
 * @extends AbstractSortedMap<K, V>
 * @implements MutableSortedMap<K, V>
 */
final class ArraySortedMap extends AbstractSortedMap implements MutableSortedMap
{
    /**
     * Creates an empty map that is ordered by the comparator.
     *
     * @template TKey
     *
     * @param Comparator<TKey> $comparator
     *
     * @return self<TKey, mixed>
     */
    public static function orderedBy(Comparator $comparator): self
    {
        return new self(new SortedKeys($comparator));
    }

    /**
     * Creates a map from one to four keys that are each followed by their value, ordered by {@see Comparators::values()}.
     * Use {@see self::ofEntries()} for more.
     *
     * @template TKey
     * @template TValue
     *
     * @param TKey $key1
     * @param TValue $value1
     * @param TKey|Missing $key2
     * @param TValue|Missing $value2
     * @param TKey|Missing $key3
     * @param TValue|Missing $value3
     * @param TKey|Missing $key4
     * @param TValue|Missing $value4
     *
     * @return self<TKey, TValue>
     *
     * @throws ArgumentCountError when a key has no value, or there are more than four pairs
     * @throws DuplicateKeyException when keys are equal
     * @throws IncomparableException when the keys cannot be compared
     */
    public static function of(
        mixed $key1,
        mixed $value1,
        mixed $key2 = Missing::Value,
        mixed $value2 = Missing::Value,
        mixed $key3 = Missing::Value,
        mixed $value3 = Missing::Value,
        mixed $key4 = Missing::Value,
        mixed $value4 = Missing::Value,
    ): self {
        return self::sortDifferent(Pairs::toEntries(func_get_args()));
    }

    /**
     * Creates a map with the given entries, ordered by {@see Comparators::values()}.
     *
     * @template TKey
     * @template TValue
     *
     * @param Entry<TKey, TValue> ...$entries
     *
     * @return self<TKey, TValue>
     *
     * @throws DuplicateKeyException when keys are equal
     * @throws IncomparableException when the keys cannot be compared
     */
    public static function ofEntries(Entry ...$entries): self
    {
        return self::sortDifferent($entries);
    }

    /**
     * Creates a map with the keys and values of the iterable. Its own order is not used. When keys are equal, the first key
     * and the last value are kept.
     *
     * PHP changes an array key such as `'1'` into the integer `1`. Use {@see self::ofEntries()} to keep the string.
     *
     * @template TOrder
     * @template TKey of TOrder
     * @template TValue
     *
     * @param iterable<TKey, TValue> $entries
     * @param Comparator<TOrder>|null $comparator {@see Comparators::values()} when null
     *
     * @return self<TKey, TValue>
     *
     * @throws IncomparableException when the keys cannot be compared
     */
    public static function from(iterable $entries, ?Comparator $comparator = null): self
    {
        return self::sort($entries, $comparator);
    }

    /**
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function put(mixed $key, mixed $value): void
    {
        $this->store($key, $value);
    }

    /**
     * @throws IncomparableException when a key cannot be compared with the others
     */
    public function putAll(iterable $entries): void
    {
        // Put in a copy, so that nothing is put when the iterable or the comparator throws an exception.
        $copy = clone $this;
        foreach ($entries as $key => $value) {
            $copy->store($key, $value);
        }

        $this->keys = $copy->keys;
        $this->values = $copy->values;
    }

    /**
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function putIfAbsent(mixed $key, mixed $value): bool
    {
        if ($this->containsKey($key)) {
            return false;
        }

        $this->store($key, $value);

        return true;
    }

    /**
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function computeIfAbsent(mixed $key, callable $callback): mixed
    {
        $index = $this->keys->find($key);
        if ($index !== null) {
            return $this->values->get($index);
        }

        $value = $callback($key);
        // Looks for the position again, because the callback can have changed the map.
        $this->store($key, $value);

        return $value;
    }

    public function remove(mixed $key): bool
    {
        $index = $this->keys->find($key);
        if ($index === null) {
            return false;
        }

        $this->removeIndex($index);

        return true;
    }

    public function clear(): void
    {
        $this->keys = new SortedKeys($this->keys->comparator);
        $this->values = new Seq();
    }

    public function removeFirstEntry(): Entry
    {
        $entry = $this->getFirstEntry();
        $this->removeIndex(0);

        return $entry;
    }

    public function removeLastEntry(): Entry
    {
        $entry = $this->getLastEntry();
        $this->removeIndex(count($this) - 1);

        return $entry;
    }

    /**
     * @return ArraySortedSet<K>
     */
    public function keySet(): ArraySortedSet
    {
        /** @var list<K> $keys */
        $keys = $this->keys->toArray();

        return ArraySortedSet::from($keys, $this->keys->comparator);
    }

    /**
     * @return ArrayList<V>
     */
    public function values(): ArrayList
    {
        /** @var iterable<V> $values */
        $values = $this->values;

        return ArrayList::from($values);
    }

    /**
     * @return ArrayList<Entry<K, V>>
     */
    public function entries(): ArrayList
    {
        return ArrayList::from($this->allEntries());
    }

    /**
     * @return ImmutableArraySortedMap<K, V>
     */
    public function toImmutable(): ImmutableArraySortedMap
    {
        return new ImmutableArraySortedMap(clone $this->keys, clone $this->values);
    }
}
