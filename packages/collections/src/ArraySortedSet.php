<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;

use function count;

/**
 * A sorted set that can be changed. It keeps its elements in a sorted array, unlike Java's `TreeSet`.
 *
 * @template E
 *
 * @extends AbstractSortedSet<E>
 * @implements MutableSortedSet<E>
 */
final class ArraySortedSet extends AbstractSortedSet implements MutableSortedSet
{
    /**
     * Creates an empty set that is ordered by the comparator.
     *
     * @template T
     *
     * @param Comparator<T> $comparator
     *
     * @return self<T>
     */
    public static function orderedBy(Comparator $comparator): self
    {
        return new self(new SortedKeys($comparator));
    }

    /**
     * Creates a set with the given elements, ordered by {@see Comparators::values()}. The first one of equal elements is
     * kept.
     *
     * @template T
     *
     * @param T ...$elements
     *
     * @return self<T>
     *
     * @throws IncomparableException when the elements cannot be compared
     */
    public static function of(mixed ...$elements): self
    {
        return new self(self::sort($elements, null));
    }

    /**
     * Creates a set with the elements of the iterable. Its keys and its own order are not used, and the first one of equal
     * elements is kept.
     *
     * @template TOrder
     * @template T of TOrder
     *
     * @param iterable<T> $elements
     * @param Comparator<TOrder>|null $comparator {@see Comparators::values()} when null
     *
     * @return self<T>
     *
     * @throws IncomparableException when the elements cannot be compared
     */
    public static function from(iterable $elements, ?Comparator $comparator = null): self
    {
        return new self(self::sort($elements, $comparator));
    }

    public function add(mixed $element): bool
    {
        if ($this->contains($element)) {
            return false;
        }

        $this->keys->add($element);

        return true;
    }

    /**
     * @throws IncomparableException when an element cannot be compared with the others
     */
    public function addAll(iterable $elements): bool
    {
        // A copy is changed, so that nothing is added when the iterable or the comparator throws an exception.
        return $this->replaceWith($this->union($elements));
    }

    public function remove(mixed $element): bool
    {
        $index = $this->keys->find($element);
        if ($index === null) {
            return false;
        }

        $this->keys->removeAt($index);

        return true;
    }

    public function removeAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, false));
    }

    public function removeIf(callable $predicate): bool
    {
        return $this->replaceWith(
            $this->filter(static fn (int $index, mixed $element): bool => !$predicate($element))
        );
    }

    public function retainAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, true));
    }

    public function clear(): void
    {
        $this->keys = new SortedKeys($this->keys->comparator);
    }

    public function removeFirst(): mixed
    {
        $element = $this->getFirst();
        $this->keys->removeAt(0);

        return $element;
    }

    public function removeLast(): mixed
    {
        $element = $this->getLast();
        $this->keys->removeAt(count($this) - 1);

        return $element;
    }

    /**
     * @return ImmutableArraySortedSet<E>
     */
    public function toImmutable(): ImmutableArraySortedSet
    {
        return new ImmutableArraySortedSet(clone $this->keys);
    }

    private function replaceWith(SortedKeys $keys): bool
    {
        $changed = $keys->count() !== count($this);
        $this->keys = $keys;

        return $changed;
    }
}
