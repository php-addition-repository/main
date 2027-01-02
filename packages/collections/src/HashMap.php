<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;
use Ds\Map as DsMap;
use Par\Collections\Exception\DuplicateKeyException;

use function func_get_args;

/**
 * A map that can be changed. Unlike Java's `HashMap`, it keeps the order in which the keys were added.
 *
 * @template K
 * @template V
 *
 * @extends AbstractMap<K, V>
 * @implements MutableMap<K, V>
 */
final class HashMap extends AbstractMap implements MutableMap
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

    public function put(mixed $key, mixed $value): void
    {
        self::store($this->entries, HashKey::wrap($key), $value);
    }

    public function putAll(iterable $entries): void
    {
        // Copied first, so that nothing is put when the iterable throws an exception.
        foreach (self::copy($entries) as $key => $value) {
            self::store($this->entries, $key, $value);
        }
    }

    public function putIfAbsent(mixed $key, mixed $value): bool
    {
        $wrapped = HashKey::wrap($key);
        if ($this->entries->hasKey($wrapped)) {
            return false;
        }

        $this->entries->put($wrapped, $value);

        return true;
    }

    public function computeIfAbsent(mixed $key, callable $callback): mixed
    {
        $wrapped = HashKey::wrap($key);
        $value = $this->entries->get($wrapped, Missing::Value);
        if ($value === Missing::Value) {
            $value = $callback($key);
            self::store($this->entries, $wrapped, $value);
        }

        return $value;
    }

    public function remove(mixed $key): bool
    {
        return $this->entries->remove(HashKey::wrap($key), Missing::Value) !== Missing::Value;
    }

    public function clear(): void
    {
        $this->entries = new DsMap();
    }

    /**
     * @return HashSet<K>
     */
    public function keySet(): HashSet
    {
        return HashSet::from($this->eachKey());
    }

    /**
     * @return ArrayList<V>
     */
    public function values(): ArrayList
    {
        /** @var iterable<V> $values */
        $values = $this->entries->values();

        return ArrayList::from($values);
    }

    /**
     * @return ArrayList<Entry<K, V>>
     */
    public function entries(): ArrayList
    {
        return ArrayList::from($this->eachEntry());
    }

    /**
     * @return ImmutableHashMap<K, V>
     */
    public function toImmutable(): ImmutableHashMap
    {
        return new ImmutableHashMap(clone $this->entries);
    }
}
