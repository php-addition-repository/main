<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Seq;
use Iterator;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\KeyNotFoundException;
use Par\Comparison\Comparator;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Values;
use Par\Types\Optional;

use function count;
use function usort;

/**
 * The part that the mutable and immutable sorted map share. A key and its value have the same index in two structures.
 *
 * @internal
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @implements SortedMap<K, V>
 */
abstract class AbstractSortedMap implements SortedMap
{
    final protected function __construct(protected SortedKeys $keys, protected Seq $values = new Seq())
    {
    }

    public function __clone()
    {
        $this->keys = clone $this->keys;
        $this->values = clone $this->values;
    }

    /**
     * PHP throws an exception when the comparator has a closure.
     *
     * @return array{list<Entry<K, V>>, Comparator<mixed>|null}
     */
    public function __serialize(): array
    {
        return [$this->allEntries(), $this->keys->comparator];
    }

    /**
     * @param array{list<Entry<mixed, mixed>>, Comparator<mixed>|null} $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct(new SortedKeys($data[1]));
        $this->appendSorted($data[0], false);
    }

    public function get(mixed $key): mixed
    {
        $index = $this->keys->find($key);

        return $index === null ? throw KeyNotFoundException::forKey($key) : $this->values->get($index);
    }

    public function getOrDefault(mixed $key, mixed $default): mixed
    {
        $index = $this->keys->find($key);

        return $index === null ? $default : $this->values->get($index);
    }

    public function containsKey(mixed $key): bool
    {
        return $this->keys->find($key) !== null;
    }

    public function containsValue(mixed $value): bool
    {
        return Values::equalsAnyIn($value, $this->values);
    }

    public function isEmpty(): bool
    {
        return count($this) === 0;
    }

    public function count(): int
    {
        return $this->keys->count();
    }

    /**
     * @return Iterator<K, V>
     */
    public function getIterator(): Iterator
    {
        foreach ($this->allEntries() as $entry) {
            yield $entry->key => $entry->value;
        }
    }

    public function equals(?Equable $other): bool
    {
        if (!$other instanceof Map || count($this) !== count($other)) {
            return false;
        }

        foreach ($other as $key => $value) {
            $index = $this->keys->find($key);
            if ($index === null || !Values::equals($this->values->get($index), $value)) {
                return false;
            }
        }

        return true;
    }

    public function getFirstEntry(): Entry
    {
        $this->assertNotEmpty();

        return $this->entryAt(0);
    }

    public function getLastEntry(): Entry
    {
        $this->assertNotEmpty();

        return $this->entryAt(count($this) - 1);
    }

    public function lowerEntry(mixed $key): Optional
    {
        return $this->optionalEntryAt($this->keys->countBefore($key) - 1);
    }

    public function floorEntry(mixed $key): Optional
    {
        return $this->optionalEntryAt($this->keys->countUpTo($key) - 1);
    }

    public function ceilingEntry(mixed $key): Optional
    {
        return $this->optionalEntryAt($this->keys->countBefore($key));
    }

    public function higherEntry(mixed $key): Optional
    {
        return $this->optionalEntryAt($this->keys->countUpTo($key));
    }

    public function headMap(mixed $to): static
    {
        return $this->slice(0, $this->keys->countBefore($to));
    }

    public function tailMap(mixed $from): static
    {
        return $this->slice($this->keys->countBefore($from), count($this));
    }

    public function subMap(mixed $from, mixed $to): static
    {
        return $this->slice($this->keys->countBefore($from), $this->keys->countBefore($to));
    }

    public function reversed(): static
    {
        return new static($this->keys->reversed(), $this->values->reversed());
    }

    /**
     * Creates a map with the keys and values of any iterable. The first one of equal keys and the last value are kept.
     *
     * @param iterable<mixed, mixed> $entries
     * @param Comparator<mixed>|null $comparator
     *
     * @return static<mixed, mixed>
     */
    final protected static function sort(iterable $entries, ?Comparator $comparator): static
    {
        $list = [];
        foreach ($entries as $key => $value) {
            $list[] = new Entry($key, $value);
        }

        $map = new static(new SortedKeys($comparator));
        $map->appendSorted($list, false);

        return $map;
    }

    /**
     * Creates a map in the default order.
     *
     * @param array<Entry<mixed, mixed>> $entries
     *
     * @return static<mixed, mixed>
     *
     * @throws DuplicateKeyException when keys are equal
     * @throws IncomparableException when the keys cannot be compared
     */
    final protected static function sortDifferent(array $entries): static
    {
        $map = new static(new SortedKeys(null));
        $map->appendSorted($entries, true);

        return $map;
    }

    /**
     * Gives a key a value. An equal key that is already there is kept.
     */
    final protected function store(mixed $key, mixed $value): void
    {
        $index = $this->keys->find($key);
        if ($index === null) {
            $this->values->insert($this->keys->add($key), $value);
        } else {
            $this->values->set($index, $value);
        }
    }

    final protected function removeIndex(int $index): void
    {
        $this->keys->removeAt($index);
        $this->values->remove($index);
    }

    /**
     * @return list<Entry<K, V>>
     */
    final protected function allEntries(): array
    {
        $entries = [];
        foreach ($this->keys->toArray() as $index => $key) {
            /** @var Entry<K, V> $entry */
            $entry = new Entry($key, $this->values->get($index));
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * Sorts entries and adds them to this map, which must be empty.
     *
     * @param array<Entry<mixed, mixed>> $entries
     *
     * @throws DuplicateKeyException when keys are equal and must be different
     * @throws IncomparableException when the keys cannot be compared
     */
    private function appendSorted(array $entries, bool $different): void
    {
        $order = $this->keys->order();
        usort($entries, static fn (Entry $entry, Entry $other): int => $order($entry->key, $other->key));

        foreach ($entries as $entry) {
            $index = $this->keys->append($entry->key);
            if ($index === count($this->values)) {
                $this->values->push($entry->value);
            } elseif ($different) {
                throw DuplicateKeyException::forKey($entry->key);
            } else {
                $this->values->set($index, $entry->value);
            }
        }
    }

    private function slice(int $from, int $to): static
    {
        return new static(
            $this->keys->slice($from, $to),
            $to > $from ? $this->values->slice($from, $to - $from) : new Seq()
        );
    }

    /**
     * @return Entry<K, V>
     */
    private function entryAt(int $index): Entry
    {
        /** @var Entry<K, V> */
        return new Entry($this->keys->get($index), $this->values->get($index));
    }

    /**
     * @return Optional<Entry<K, V>>
     */
    private function optionalEntryAt(int $index): Optional
    {
        return Optional::fromNullable($index >= 0 && $index < count($this) ? $this->entryAt($index) : null);
    }

    private function assertNotEmpty(): void
    {
        if ($this->isEmpty()) {
            throw EmptyCollectionException::create();
        }
    }
}
