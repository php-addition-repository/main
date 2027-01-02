<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;
use Ds\Map as DsMap;
use Iterator;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Collections\Exception\KeyNotFoundException;
use Par\Comparison\Equable;
use Par\Comparison\Values;

use function count;
use function extension_loaded;
use function in_array;
use function sprintf;

/**
 * The part that the mutable and immutable map share.
 *
 * The entries are in a `Ds\Map`, with the keys that {@see HashKey} makes. The extension shares the data between an instance
 * and its clone until one of them changes, so cloning is the fast way to copy a map. Subclasses can read the protected
 * property of each other.
 *
 * @internal
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @implements Map<K, V>
 */
abstract class AbstractMap implements Map
{
    private const MAX_PAIRS = 4;

    /**
     * @param DsMap<mixed, mixed> $entries
     */
    final protected function __construct(protected DsMap $entries)
    {
    }

    public function __clone()
    {
        $this->entries = clone $this->entries;
    }

    /**
     * @return list<array{K, V}>
     */
    public function __serialize(): array
    {
        $data = [];
        foreach ($this as $key => $value) {
            $data[] = [$key, $value];
        }

        return $data;
    }

    /**
     * @param array<array{mixed, mixed}> $data
     */
    public function __unserialize(array $data): void
    {
        // The hash of an object can be its identity, which is different now.
        $this->entries = new DsMap();
        foreach ($data as [$key, $value]) {
            self::store($this->entries, HashKey::wrap($key), $value);
        }
    }

    public function get(mixed $key): mixed
    {
        $value = $this->entries->get(HashKey::wrap($key), Missing::Value);
        if ($value === Missing::Value) {
            throw KeyNotFoundException::forKey($key);
        }

        return $value;
    }

    public function getOrDefault(mixed $key, mixed $default): mixed
    {
        return $this->entries->get(HashKey::wrap($key), $default);
    }

    public function containsKey(mixed $key): bool
    {
        return $this->entries->hasKey(HashKey::wrap($key));
    }

    public function containsValue(mixed $value): bool
    {
        return Values::equalsAnyIn($value, $this->entries->values());
    }

    public function isEmpty(): bool
    {
        return $this->entries->isEmpty();
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return Iterator<K, V>
     */
    public function getIterator(): Iterator
    {
        // The clone keeps later changes out of the loop.
        foreach (clone $this->entries as $key => $value) {
            yield HashKey::unwrap($key) => $value;
        }
    }

    public function equals(?Equable $other): bool
    {
        if (!$other instanceof Map || count($this) !== count($other)) {
            return false;
        }

        foreach ($other as $key => $otherValue) {
            $value = $this->entries->get(HashKey::wrap($key), Missing::Value);
            if ($value === Missing::Value || !Values::equals($value, $otherValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return Iterator<int, K>
     */
    final protected function eachKey(): Iterator
    {
        foreach ($this as $key => $value) {
            yield $key;
        }
    }

    /**
     * @return Iterator<int, Entry<K, V>>
     */
    final protected function eachEntry(): Iterator
    {
        foreach ($this as $key => $value) {
            yield new Entry($key, $value);
        }
    }

    /**
     * Copies the keys and values of any iterable to a new structure.
     *
     * @param iterable<mixed, mixed> $entries
     *
     * @return DsMap<mixed, mixed>
     */
    final protected static function copy(iterable $entries): DsMap
    {
        if ($entries instanceof self) {
            return clone $entries->entries;
        }

        $copy = new DsMap();
        foreach ($entries as $key => $value) {
            self::store($copy, HashKey::wrap($key), $value);
        }

        return $copy;
    }

    /**
     * Creates a structure from arguments that are a key and a value in turn.
     *
     * @param array<mixed> $arguments
     *
     * @return DsMap<mixed, mixed>
     *
     * @throws ArgumentCountError when a key has no value, or there are too many pairs
     * @throws DuplicateKeyException when keys are equal
     */
    final protected static function pairs(array $arguments): DsMap
    {
        $count = count($arguments);
        // A named argument can leave a gap, which then has the default.
        if ($count % 2 !== 0 || in_array(Missing::Value, $arguments, true)) {
            throw new ArgumentCountError('Every key needs a value');
        }
        if ($count > 2 * self::MAX_PAIRS) {
            throw new ArgumentCountError(
                sprintf('Unable to create a map from more than %d pairs, use ofEntries() or from()', self::MAX_PAIRS)
            );
        }

        $entries = new DsMap();
        for ($index = 0; $index < $count; $index += 2) {
            self::storeNew($entries, $arguments[$index], $arguments[$index + 1]);
        }

        return $entries;
    }

    /**
     * Creates a structure from entries.
     *
     * @param array<Entry<mixed, mixed>> $entries
     *
     * @return DsMap<mixed, mixed>
     *
     * @throws DuplicateKeyException when keys are equal
     */
    final protected static function entriesOf(array $entries): DsMap
    {
        $copy = new DsMap();
        foreach ($entries as $entry) {
            self::storeNew($copy, $entry->key, $entry->value);
        }

        return $copy;
    }

    /**
     * Gives a key a value. An equal key that is already there is kept.
     *
     * @param DsMap<mixed, mixed> $entries
     */
    final protected static function store(DsMap $entries, mixed $key, mixed $value): void
    {
        // The extension keeps an equal key, but the polyfill replaces it with the new one.
        if (!extension_loaded('ds') && $key instanceof HashKey) {
            foreach ($entries as $existing => $existingValue) {
                if ($key->equals($existing)) {
                    $key = $existing;
                    break;
                }
            }
        }

        $entries->put($key, $value);
    }

    /**
     * Adds a key that must not be there yet.
     *
     * @param DsMap<mixed, mixed> $entries
     */
    private static function storeNew(DsMap $entries, mixed $key, mixed $value): void
    {
        $wrapped = HashKey::wrap($key);
        if ($entries->hasKey($wrapped)) {
            throw DuplicateKeyException::forKey($key);
        }

        $entries->put($wrapped, $value);
    }
}
