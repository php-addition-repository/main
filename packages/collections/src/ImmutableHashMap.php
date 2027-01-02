<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function func_get_args;
use function sort;

use const SORT_STRING;

/**
 * A map that always has the same entries, in the order in which the keys were added.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @extends AbstractMap<K, V>
 * @implements ImmutableMap<K, V>
 */
final class ImmutableHashMap extends AbstractMap implements ImmutableMap
{
    /**
     * Creates a map from one to four keys that are each followed by their value. Use {@see self::ofEntries()} for more.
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
        return new self(self::pairs(func_get_args()));
    }

    /**
     * Creates a map with the given entries.
     *
     * @template TKey
     * @template TValue
     *
     * @param Entry<TKey, TValue> ...$entries
     *
     * @return self<TKey, TValue>
     *
     * @throws DuplicateKeyException when keys are equal
     */
    public static function ofEntries(Entry ...$entries): self
    {
        return new self(self::entriesOf($entries));
    }

    /**
     * Creates a map with the keys and values of the iterable. When keys are equal, the first key and the last value are
     * kept.
     *
     * PHP changes an array key such as `'1'` into the integer `1`. Use {@see self::ofEntries()} to keep the string.
     *
     * @template TKey
     * @template TValue
     *
     * @param iterable<TKey, TValue> $entries
     *
     * @return self<TKey, TValue>
     */
    public static function from(iterable $entries): self
    {
        return new self(self::copy($entries));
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
        $entries = clone $this->entries;
        self::store($entries, HashKey::wrap($key), $value);

        return new self($entries);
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
        $all = clone $this->entries;
        foreach ($entries as $key => $value) {
            self::store($all, HashKey::wrap($key), $value);
        }

        return new self($all);
    }

    /**
     * @return self<K, V>
     */
    public function without(mixed $key): self
    {
        $wrapped = HashKey::wrap($key);
        if (!$this->entries->hasKey($wrapped)) {
            return $this;
        }

        $entries = clone $this->entries;
        $entries->remove($wrapped);

        return new self($entries);
    }

    /**
     * @return ImmutableHashSet<K>
     */
    public function keySet(): ImmutableHashSet
    {
        return ImmutableHashSet::from($this->eachKey());
    }

    /**
     * @return ImmutableArrayList<V>
     */
    public function values(): ImmutableArrayList
    {
        /** @var iterable<V> $values */
        $values = $this->entries->values();

        return ImmutableArrayList::from($values);
    }

    /**
     * @return ImmutableArrayList<Entry<K, V>>
     */
    public function entries(): ImmutableArrayList
    {
        return ImmutableArrayList::from($this->eachEntry());
    }

    /**
     * @return HashMap<K, V>
     *
     * @phpstan-ignore generics.variance, generics.variance (safe, because the returned map is a new one that nobody else uses)
     */
    public function toMutable(): HashMap
    {
        return new HashMap(clone $this->entries);
    }

    /**
     * Returns a hash of the keys and values, made with {@see Values::hash()}. It does not depend on their order.
     *
     * @throws UnhashableException when a value is equable but not hashable
     */
    public function hash(): int|string
    {
        $hashes = [];
        foreach ($this->eachEntry() as $entry) {
            $hashes[] = (string) $entry->hash();
        }
        sort($hashes, SORT_STRING);

        return Values::hash($hashes);
    }
}
