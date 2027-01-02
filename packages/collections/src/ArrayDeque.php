<?php

declare(strict_types=1);

namespace Par\Collections;

use Iterator;
use Par\Comparison\Equable;
use Par\Stream\Stream;

use function count;

/**
 * A queue that gives its elements in the order in which they were added. It can also be used as a stack.
 *
 * @template E
 *
 * @implements Deque<E>
 */
final class ArrayDeque implements Deque
{
    /**
     * @param ArrayList<E> $elements
     */
    private function __construct(private ArrayList $elements)
    {
    }

    /**
     * Creates a queue with the given elements. The first one is the first to be removed.
     *
     * @template T
     *
     * @param T ...$elements
     *
     * @return self<T>
     */
    public static function of(mixed ...$elements): self
    {
        return new self(ArrayList::from($elements));
    }

    /**
     * Creates a queue with the elements of the iterable. Its keys are not used.
     *
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return self<T>
     */
    public static function from(iterable $elements): self
    {
        return new self(ArrayList::from($elements));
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
     * @param array<E> $data
     */
    public function __unserialize(array $data): void
    {
        $this->elements = ArrayList::from($data);
    }

    public function contains(mixed $element): bool
    {
        return $this->elements->contains($element);
    }

    public function containsAll(iterable $elements): bool
    {
        return $this->elements->containsAll($elements);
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
        return $this->elements->toArray();
    }

    /**
     * @return Iterator<int, E>
     */
    public function getIterator(): Iterator
    {
        yield from $this->elements;
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof Queue && $this->elements->equals($other->toImmutable());
    }

    public function add(mixed $element): bool
    {
        return $this->elements->add($element);
    }

    public function addAll(iterable $elements): bool
    {
        return $this->elements->addAll($elements);
    }

    public function remove(mixed $element): bool
    {
        return $this->elements->remove($element);
    }

    public function removeAll(iterable $elements): bool
    {
        return $this->elements->removeAll($elements);
    }

    public function removeIf(callable $predicate): bool
    {
        return $this->elements->removeIf($predicate);
    }

    public function retainAll(iterable $elements): bool
    {
        return $this->elements->retainAll($elements);
    }

    public function clear(): void
    {
        $this->elements->clear();
    }

    public function addFirst(mixed $element): void
    {
        $this->elements->addFirst($element);
    }

    public function addLast(mixed $element): void
    {
        $this->elements->addLast($element);
    }

    public function getFirst(): mixed
    {
        return $this->elements->getFirst();
    }

    public function getLast(): mixed
    {
        return $this->elements->getLast();
    }

    public function peek(): mixed
    {
        return $this->isEmpty() ? null : $this->getFirst();
    }

    public function peekLast(): mixed
    {
        return $this->isEmpty() ? null : $this->getLast();
    }

    public function removeFirst(): mixed
    {
        return $this->elements->removeFirst();
    }

    public function removeLast(): mixed
    {
        return $this->elements->removeLast();
    }

    public function poll(): mixed
    {
        return $this->isEmpty() ? null : $this->removeFirst();
    }

    public function pollLast(): mixed
    {
        return $this->isEmpty() ? null : $this->removeLast();
    }

    /**
     * @return ImmutableArrayList<E>
     */
    public function toImmutable(): ImmutableArrayList
    {
        return $this->elements->toImmutable();
    }
}
