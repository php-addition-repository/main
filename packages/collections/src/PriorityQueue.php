<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Heap;
use Iterator;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Values;
use Par\Stream\Stream;

use function array_column;
use function count;

/**
 * A queue that gives the smallest element first, according to a comparator. Elements with the same position are given in
 * the order in which they were added.
 *
 * The comparator must be able to compare all elements with each other. The position of an element must not change while it
 * is in the queue.
 *
 * @template E
 *
 * @implements Queue<E>
 */
final class PriorityQueue implements Queue
{
    /**
     * Each entry has an element and its serial number. The numbers keep the order of elements with the same position,
     * because `Ds\Heap` does not do that.
     */
    private Heap $entries;

    private int $nextNumber = 0;

    /**
     * @param iterable<E> $elements
     * @param Comparator<E>|null $comparator null for the default order, which can always be serialized
     */
    private function __construct(iterable $elements, private ?Comparator $comparator)
    {
        $this->entries = $this->createHeap();
        foreach ($elements as $element) {
            $this->push($element);
        }
    }

    /**
     * Creates an empty queue that is ordered by the comparator.
     *
     * @template T
     *
     * @param Comparator<T> $comparator
     *
     * @return self<T>
     */
    public static function orderedBy(Comparator $comparator): self
    {
        return new self([], $comparator);
    }

    /**
     * Creates a queue with the given elements, ordered by {@see Comparators::values()}.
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
        return new self($elements, null);
    }

    /**
     * Creates a queue with the elements of the iterable. Its keys and its own order are not used.
     *
     * @template T
     *
     * @param iterable<T> $elements
     * @param Comparator<T>|null $comparator {@see Comparators::values()} when null
     *
     * @return self<T>
     *
     * @throws IncomparableException when the elements cannot be compared
     */
    public static function from(iterable $elements, ?Comparator $comparator = null): self
    {
        return new self($elements, $comparator);
    }

    public function __clone()
    {
        $this->entries = clone $this->entries;
    }

    /**
     * `Ds\Heap` loses its comparator when it is serialized. PHP throws an exception when the comparator has a closure.
     *
     * @return array{list<E>, Comparator<E>|null}
     */
    public function __serialize(): array
    {
        return [$this->toArray(), $this->comparator];
    }

    /**
     * @param array{list<E>, Comparator<E>|null} $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct(...$data);
    }

    public function contains(mixed $element): bool
    {
        return $this->toImmutable()->contains($element);
    }

    public function containsAll(iterable $elements): bool
    {
        return $this->toImmutable()->containsAll($elements);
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
     * @return Stream<E>
     */
    public function stream(): Stream
    {
        return Stream::from($this);
    }

    public function toArray(): array
    {
        return array_column($this->sortedEntries(), 0);
    }

    /**
     * @return Iterator<int, E>
     */
    public function getIterator(): Iterator
    {
        yield from $this->toArray();
    }

    /**
     * Compares the elements and their order, but not the comparators.
     */
    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->toImmutable()->equals($other->toImmutable());
    }

    /**
     * @throws IncomparableException when the element cannot be compared with the others
     */
    public function add(mixed $element): bool
    {
        if (!$this->isEmpty()) {
            // Ds\Heap keeps the element when the comparator throws an exception, so find that out first.
            $this->order()->compare($element, $this->getFirst());
        }

        $this->push($element);

        return true;
    }

    /**
     * @throws IncomparableException when the elements cannot be compared
     */
    public function addAll(iterable $elements): bool
    {
        // Added to a copy, so that nothing is added when the iterable or the comparator throws an exception.
        $copy = clone $this;
        foreach ($elements as $element) {
            $copy->push($element);
        }

        $changed = count($copy) !== count($this);
        $this->entries = $copy->entries;
        $this->nextNumber = $copy->nextNumber;

        return $changed;
    }

    public function remove(mixed $element): bool
    {
        $removed = false;

        return $this->removeIf(static function (mixed $candidate) use ($element, &$removed): bool {
            if ($removed) {
                return false;
            }

            return $removed = Values::equals($candidate, $element);
        });
    }

    public function removeAll(iterable $elements): bool
    {
        $collection = self::searchable($elements);

        return $this->removeIf(static fn (mixed $element): bool => $collection->contains($element));
    }

    public function removeIf(callable $predicate): bool
    {
        $entries = $this->createHeap();
        foreach ($this->sortedEntries() as $entry) {
            if (!$predicate($entry[0])) {
                $entries->push($entry);
            }
        }

        $changed = count($entries) !== count($this);
        $this->entries = $entries;

        return $changed;
    }

    public function retainAll(iterable $elements): bool
    {
        $collection = self::searchable($elements);

        return $this->removeIf(static fn (mixed $element): bool => !$collection->contains($element));
    }

    public function clear(): void
    {
        $this->entries = $this->createHeap();
    }

    public function getFirst(): mixed
    {
        if ($this->isEmpty()) {
            throw EmptyCollectionException::create();
        }

        return $this->entries->peek()[0];
    }

    public function peek(): mixed
    {
        return $this->isEmpty() ? null : $this->getFirst();
    }

    public function removeFirst(): mixed
    {
        if ($this->isEmpty()) {
            throw EmptyCollectionException::create();
        }

        return $this->entries->pop()[0];
    }

    public function poll(): mixed
    {
        return $this->isEmpty() ? null : $this->removeFirst();
    }

    /**
     * @return ImmutableArrayList<E>
     */
    public function toImmutable(): ImmutableArrayList
    {
        return ImmutableArrayList::from($this->toArray());
    }

    /**
     * @param E $element
     */
    private function push(mixed $element): void
    {
        $this->entries->push([$element, $this->nextNumber++]);
    }

    /**
     * @return Comparator<E>
     */
    private function order(): Comparator
    {
        return $this->comparator ?? Comparators::values();
    }

    /**
     * @return list<array{E, int}>
     */
    private function sortedEntries(): array
    {
        /** @var list<array{E, int}> */
        return $this->entries->toArray();
    }

    private function createHeap(): Heap
    {
        $comparator = $this->order();

        // The arguments are swapped, because Ds\Heap gives the largest entry first.
        return new Heap([], static fn (array $entry, array $otherEntry): int =>
            $comparator->compare($otherEntry[0], $entry[0])->value ?: $otherEntry[1] <=> $entry[1]);
    }

    /**
     * Looking for an element in a priority queue sorts it every time, so that one is copied to a list.
     *
     * @param iterable<mixed> $elements
     *
     * @return Collection<mixed>
     */
    private static function searchable(iterable $elements): Collection
    {
        return $elements instanceof Collection && !$elements instanceof self ? $elements : ArrayList::from($elements);
    }
}
