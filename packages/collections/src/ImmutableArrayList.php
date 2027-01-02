<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Seq;
use Par\Collections\Internal\SeqSequence;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function array_values;

/**
 * A sequence that always has the same elements.
 *
 * @template-covariant E
 *
 * @extends SeqSequence<E>
 * @implements ImmutableSequence<E>
 */
final class ImmutableArrayList extends SeqSequence implements ImmutableSequence
{
    /**
     * Creates a list with the given elements.
     *
     * @template T
     *
     * @param T ...$elements
     *
     * @return self<T>
     */
    public static function of(mixed ...$elements): self
    {
        return new self(new Seq(array_values($elements)));
    }

    /**
     * Creates a list with the elements of the iterable. Its keys are not used.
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
        $elements = clone $this->elements;
        $elements->push($element);

        return new self($elements);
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
        $all = clone $this->elements;
        foreach ($elements as $element) {
            $all->push($element);
        }

        return new self($all);
    }

    /**
     * @return self<E>
     */
    public function without(mixed $element): self
    {
        $index = $this->indexOf($element);
        if ($index === null) {
            return $this;
        }

        $elements = clone $this->elements;
        $elements->remove($index);

        return new self($elements);
    }

    /**
     * @return self<E>
     */
    public function withoutAll(iterable $elements): self
    {
        return new self($this->matching($elements, false));
    }

    /**
     * @return self<E>
     */
    public function subList(int $from, int $to): self
    {
        return new self($this->range($from, $to));
    }

    /**
     * @return self<E>
     */
    public function reversed(): self
    {
        return new self($this->elements->reversed());
    }

    /**
     * @return ArrayList<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned list is a new one that nobody else uses)
     */
    public function toMutable(): ArrayList
    {
        return new ArrayList(clone $this->elements);
    }

    /**
     * Returns a hash of the elements and their order, made with {@see Values::hash()}.
     *
     * @throws UnhashableException when an element is equable but not hashable
     */
    public function hash(): int|string
    {
        return Values::hash($this->toArray());
    }
}
