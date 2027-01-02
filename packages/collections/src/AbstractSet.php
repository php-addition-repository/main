<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Set as DsSet;
use Iterator;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Stream\Stream;

use function array_map;
use function count;

/**
 * The part that the mutable and immutable set share.
 *
 * The elements are in a `Ds\Set`, as the keys that {@see HashKey} makes of them. The extension shares the data between an
 * instance and its clone until one of them changes, so cloning is the fast way to copy a set. Subclasses can read the
 * protected property of each other.
 *
 * @internal
 *
 * @template-covariant E
 *
 * @implements Set<E>
 */
abstract class AbstractSet implements Set
{
    /**
     * @param DsSet<mixed> $keys
     */
    final protected function __construct(protected DsSet $keys)
    {
    }

    public function __clone()
    {
        $this->keys = clone $this->keys;
    }

    /**
     * @return list<E>
     */
    public function __serialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param array<mixed> $data
     */
    public function __unserialize(array $data): void
    {
        // The hash of an object can be its identity, which is different now.
        $this->keys = self::copy($data);
    }

    public function contains(mixed $element): bool
    {
        return $this->keys->contains(HashKey::wrap($element));
    }

    public function containsAll(iterable $elements): bool
    {
        foreach ($elements as $element) {
            if (!$this->contains($element)) {
                return false;
            }
        }

        return true;
    }

    public function isEmpty(): bool
    {
        return $this->keys->isEmpty();
    }

    public function count(): int
    {
        return count($this->keys);
    }

    /**
     * @return Stream<E>
     */
    public function stream(): Stream
    {
        return Stream::from($this);
    }

    public function toArray(): array
    {
        /** @var list<E> */
        return array_map(HashKey::unwrap(...), $this->keys->toArray());
    }

    /**
     * @return Iterator<int, E>
     */
    public function getIterator(): Iterator
    {
        // The clone keeps later changes out of the loop.
        foreach (clone $this->keys as $key) {
            yield HashKey::unwrap($key);
        }
    }

    public function equals(?Equable $other): bool
    {
        try {
            return $other instanceof Set && count($this) === count($other) && $this->containsAll($other);
        } catch (UnhashableException) {
            // A sorted set can have an element without a hash, which cannot be in this set.
            return false;
        }
    }

    /**
     * Collects the keys of the elements of any iterable in a new structure.
     *
     * @param iterable<mixed> $elements
     *
     * @return DsSet<mixed>
     */
    final protected static function copy(iterable $elements): DsSet
    {
        if ($elements instanceof self) {
            return clone $elements->keys;
        }

        $keys = new DsSet();
        foreach ($elements as $element) {
            self::put($keys, HashKey::wrap($element));
        }

        return $keys;
    }

    /**
     * Adds a key, unless there is an equal one.
     *
     * @param DsSet<mixed> $keys
     *
     * @return bool Whether the key was added
     */
    final protected static function put(DsSet $keys, mixed $key): bool
    {
        // Adding an equal key replaces the existing one with the polyfill, but not with the extension.
        if ($keys->contains($key)) {
            return false;
        }

        $keys->add($key);

        return true;
    }

    /**
     * Returns the keys of the elements that are, or are not, equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     *
     * @return DsSet<mixed>
     */
    final protected function matching(iterable $elements, bool $matches): DsSet
    {
        $given = self::copy($elements);

        return $this->keys->filter(static fn (mixed $key): bool => $given->contains($key) === $matches);
    }
}
