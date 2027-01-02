<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function func_get_args;

/**
 * A sorted map that always has the same entries.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends AbstractSortedMap<K, V>
 * @implements ImmutableSortedMap<K, V>
 */
final class ImmutableArraySortedMap extends AbstractSortedMap implements ImmutableSortedMap
{
    /**
     * Creates an empty map that is ordered by the comparator.
     *
     * @template TKey
     *
     * @param Comparator<TKey> $comparator
     *
     * @return self<TKey, never>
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
     * @template TKey
     * @template TValue
     *
     * @param TKey $key
     * @param TValue $value
     *
     * @return self<K|TKey, V|TValue>
     */
    public function with(mixed $key, mixed $value): self
    {
        $copy = clone $this;
        $copy->store($key, $value);

        return $copy;
    }

    /**
     * @template TKey
     * @template TValue
     *
     * @param iterable<TKey, TValue> $entries
     *
     * @return self<K|TKey, V|TValue>
     */
    public function withAll(iterable $entries): self
    {
        $copy = clone $this;
        foreach ($entries as $key => $value) {
            $copy->store($key, $value);
        }

        return $copy;
    }

    /**
     * @return self<K, V>
     */
    public function without(mixed $key): self
    {
        $index = $this->keys->find($key);
        if ($index === null) {
            return $this;
        }

        $copy = clone $this;
        $copy->removeIndex($index);

        return $copy;
    }

    /**
     * @return ImmutableArraySortedSet<K>
     */
    public function keySet(): ImmutableArraySortedSet
    {
        /** @var list<K> $keys */
        $keys = $this->keys->toArray();

        return ImmutableArraySortedSet::from($keys, $this->keys->comparator);
    }

    /**
     * @return ImmutableArrayList<V>
     */
    public function values(): ImmutableArrayList
    {
        /** @var iterable<V> $values */
        $values = $this->values;

        return ImmutableArrayList::from($values);
    }

    /**
     * @return ImmutableArrayList<Entry<K, V>>
     */
    public function entries(): ImmutableArrayList
    {
        return ImmutableArrayList::from($this->allEntries());
    }

    /**
     * @return ArraySortedMap<K, V>
     *
     * @phpstan-ignore generics.variance, generics.variance (safe, because the returned map is a new one that nobody else uses)
     */
    public function toMutable(): ArraySortedMap
    {
        return new ArraySortedMap(clone $this->keys, clone $this->values);
    }

    /**
     * Returns a hash of the keys and values, made with {@see Values::hash()}. It does not depend on their order.
     *
     * @throws UnhashableException when a key or value is equable but not hashable
     */
    public function hash(): int|string
    {
        return UnorderedHash::of($this->allEntries());
    }
}
