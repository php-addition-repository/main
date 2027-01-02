<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Values;

/**
 * A set that always has the same elements, in the order in which they were added.
 *
 * @template-covariant E
 *
 * @extends AbstractSet<E>
 * @implements ImmutableSet<E>
 */
final class ImmutableHashSet extends AbstractSet implements ImmutableSet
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

    /**
     * @template T
     *
     * @param T $element
     *
     * @return self<E|T>
     */
    public function with(mixed $element): self
    {
        $key = HashKey::wrap($element);
        if ($this->keys->contains($key)) {
            return $this;
        }

        $keys = clone $this->keys;
        $keys->add($key);

        return new self($keys);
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
        $keys = clone $this->keys;
        foreach ($elements as $element) {
            self::put($keys, HashKey::wrap($element));
        }

        return new self($keys);
    }

    /**
     * @return self<E>
     */
    public function without(mixed $element): self
    {
        $key = HashKey::wrap($element);
        if (!$this->keys->contains($key)) {
            return $this;
        }

        $keys = clone $this->keys;
        $keys->remove($key);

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
     * @return HashSet<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned set is a new one that nobody else uses)
     */
    public function toMutable(): HashSet
    {
        return new HashSet(clone $this->keys);
    }

    /**
     * Returns a hash of the elements, made with {@see Values::hash()}. It does not depend on their order.
     */
    public function hash(): int|string
    {
        return UnorderedHash::of($this);
    }
}
