<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Seq;
use Iterator;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\IndexOutOfBoundsException;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Stream\Stream;

use function array_values;
use function count;
use function is_object;

/**
 * The part that the mutable and immutable sequence share.
 *
 * The elements are in a `Ds\Seq`. The extension shares the data between an instance and its clone until one of them
 * changes, so cloning is the fast way to copy a sequence. Subclasses can read the protected property of each other.
 *
 * @internal
 *
 * @template-covariant E
 *
 * @implements Sequence<E>
 */
abstract class AbstractSequence implements Sequence
{
    final protected function __construct(protected Seq $elements)
    {
    }

    public function __clone()
    {
        $this->elements = clone $this->elements;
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
        $this->elements = new Seq(array_values($data));
    }

    public function contains(mixed $element): bool
    {
        return $this->indexOf($element) !== null;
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
        return $this->elements->isEmpty();
    }

    public function count(): int
    {
        return count($this->elements);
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
        return $this->elements->toArray();
    }

    /**
     * @return Iterator<int, E>
     */
    public function getIterator(): Iterator
    {
        // The clone keeps later changes out of the loop.
        yield from clone $this->elements;
    }

    public function equals(?Equable $other): bool
    {
        if (!$other instanceof Sequence || count($this) !== count($other)) {
            return false;
        }

        $otherElements = $other->toArray();
        foreach ($this->elements as $index => $element) {
            if (!Values::equals($element, $otherElements[$index])) {
                return false;
            }
        }

        return true;
    }

    public function get(int $index): mixed
    {
        $this->assertIndex($index);

        return $this->elements->get($index);
    }

    public function getFirst(): mixed
    {
        $this->assertNotEmpty();

        return $this->elements->first();
    }

    public function getLast(): mixed
    {
        $this->assertNotEmpty();

        return $this->elements->last();
    }

    public function indexOf(mixed $element): ?int
    {
        if (!is_object($element)) {
            // Only an identical value is equal to a value that is not an object.
            $index = $this->elements->find($element);

            return $index === false ? null : $index;
        }

        foreach ($this->elements as $index => $candidate) {
            if (Values::equals($candidate, $element)) {
                return $index;
            }
        }

        return null;
    }

    public function lastIndexOf(mixed $element): ?int
    {
        for ($index = count($this) - 1; $index >= 0; $index--) {
            if (Values::equals($this->elements->get($index), $element)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Returns the elements from one index up to, but not including, another.
     */
    final protected function range(int $from, int $to): Seq
    {
        if ($from < 0 || $to > count($this) || $from > $to) {
            throw IndexOutOfBoundsException::forRange($from, $to, count($this));
        }

        return $this->elements->slice($from, $to - $from);
    }

    /**
     * Copies the elements of any iterable to a new structure.
     *
     * @param iterable<mixed> $elements
     */
    final protected static function copy(iterable $elements): Seq
    {
        if ($elements instanceof self) {
            return clone $elements->elements;
        }

        $copy = new Seq();
        foreach ($elements as $element) {
            $copy->push($element);
        }

        return $copy;
    }

    /**
     * Returns the elements that are, or are not, equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     */
    final protected function matching(iterable $elements, bool $matches): Seq
    {
        // A collection can have a faster way to find an element than this class.
        $collection = $elements instanceof Collection ? $elements : new static(self::copy($elements));

        return $this->elements->filter(
            static fn (mixed $element): bool => $collection->contains($element) === $matches
        );
    }

    final protected function assertIndex(int $index): void
    {
        if ($index < 0 || $index >= count($this)) {
            throw IndexOutOfBoundsException::forIndex($index, count($this));
        }
    }

    final protected function assertNotEmpty(): void
    {
        if ($this->isEmpty()) {
            throw EmptyCollectionException::create();
        }
    }
}
