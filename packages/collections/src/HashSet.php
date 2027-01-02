<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Set as DsSet;

use function count;

/**
 * A set that can be changed. Unlike Java's `HashSet`, it keeps the order in which the elements were added.
 *
 * @template E
 *
 * @extends AbstractSet<E>
 * @implements MutableSet<E>
 */
final class HashSet extends AbstractSet implements MutableSet
{
    /**
     * Creates a set with the given elements. The first one of equal elements is kept.
     *
     * @template T
     *
     * @param T ...$elements
     *
     * @return self<T>
     */
    public static function of(mixed ...$elements): self
    {
        return new self(self::copy($elements));
    }

    /**
     * Creates a set with the elements of the iterable. Its keys are not used, and the first one of equal elements is kept.
     *
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return self<T>
     */
    public static function from(iterable $elements): self
    {
        return new self(self::copy($elements));
    }

    public function add(mixed $element): bool
    {
        return self::put($this->keys, HashKey::wrap($element));
    }

    public function addAll(iterable $elements): bool
    {
        $before = count($this);

        // Copied first, so that nothing is added when the iterable throws an exception.
        foreach (self::copy($elements) as $key) {
            self::put($this->keys, $key);
        }

        return count($this) !== $before;
    }

    public function remove(mixed $element): bool
    {
        $key = HashKey::wrap($element);
        if (!$this->keys->contains($key)) {
            return false;
        }

        $this->keys->remove($key);

        return true;
    }

    public function removeAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, false));
    }

    public function removeIf(callable $predicate): bool
    {
        return $this->replaceWith(
            $this->keys->filter(static fn (mixed $key): bool => !$predicate(HashKey::unwrap($key)))
        );
    }

    public function retainAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, true));
    }

    public function clear(): void
    {
        $this->keys = new DsSet();
    }

    /**
     * @return ImmutableHashSet<E>
     */
    public function toImmutable(): ImmutableHashSet
    {
        return new ImmutableHashSet(clone $this->keys);
    }

    /**
     * @param DsSet<mixed> $keys
     */
    private function replaceWith(DsSet $keys): bool
    {
        $changed = count($keys) !== count($this);
        $this->keys = $keys;

        return $changed;
    }
}
