<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

/**
 * A sorted set that always has the same elements.
 *
 * @template-covariant E
 *
 * @extends AbstractSortedSet<E>
 * @implements ImmutableSortedSet<E>
 */
final class ImmutableArraySortedSet extends AbstractSortedSet implements ImmutableSortedSet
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

    /**
     * @template T
     *
     * @param T $element
     *
     * @return self<E|T>
     */
    public function with(mixed $element): self
    {
        return $this->contains($element) ? $this : new self($this->union([$element]));
    }

    /**
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return self<E|T>
     */
    public function withAll(iterable $elements): self
    {
        return new self($this->union($elements));
    }

    /**
     * @return self<E>
     */
    public function without(mixed $element): self
    {
        $index = $this->keys->find($element);
        if ($index === null) {
            return $this;
        }

        $keys = clone $this->keys;
        $keys->removeAt($index);

        return new self($keys);
    }

    /**
     * @return self<E>
     */
    public function withoutAll(iterable $elements): self
    {
        return new self($this->matching($elements, false));
    }

    /**
     * @return ArraySortedSet<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned set is a new one that nobody else uses)
     */
    public function toMutable(): ArraySortedSet
    {
        return new ArraySortedSet(clone $this->keys);
    }

    /**
     * Returns a hash of the elements, made with {@see Values::hash()}. It does not depend on their order.
     *
     * @throws UnhashableException when an element is equable but not hashable
     */
    public function hash(): int|string
    {
        return UnorderedHash::of($this);
    }
}
