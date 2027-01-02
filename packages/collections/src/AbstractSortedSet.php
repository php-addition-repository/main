<?php

declare(strict_types=1);

namespace Par\Collections;

use Iterator;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Comparator;
use Par\Comparison\Equable;
use Par\Stream\Stream;
use Par\Types\Optional;

use function count;
use function usort;

/**
 * The part that the mutable and immutable sorted set share.
 *
 * @internal
 *
 * @template-covariant E
 *
 * @implements SortedSet<E>
 */
abstract class AbstractSortedSet implements SortedSet
{
    final protected function __construct(protected SortedKeys $keys)
    {
    }

    public function __clone()
    {
        $this->keys = clone $this->keys;
    }

    /**
     * PHP throws an exception when the comparator has a closure.
     *
     * @return array{list<E>, Comparator<mixed>|null}
     */
    public function __serialize(): array
    {
        return [$this->toArray(), $this->keys->comparator];
    }

    /**
     * @param array{list<mixed>, Comparator<mixed>|null} $data
     */
    public function __unserialize(array $data): void
    {
        $this->keys = self::sort(...$data);
    }

    public function contains(mixed $element): bool
    {
        return $this->keys->find($element) !== null;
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
        return count($this) === 0;
    }

    public function count(): int
    {
        return $this->keys->count();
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
        return $this->keys->toArray();
    }

    /**
     * @return Iterator<int, E>
     */
    public function getIterator(): Iterator
    {
        yield from $this->toArray();
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof Set && count($this) === count($other) && $this->containsAll($other);
    }

    public function getFirst(): mixed
    {
        $this->assertNotEmpty();

        return $this->keys->get(0);
    }

    public function getLast(): mixed
    {
        $this->assertNotEmpty();

        return $this->keys->get(count($this) - 1);
    }

    public function lower(mixed $element): Optional
    {
        return $this->at($this->keys->countBefore($element) - 1);
    }

    public function floor(mixed $element): Optional
    {
        return $this->at($this->keys->countUpTo($element) - 1);
    }

    public function ceiling(mixed $element): Optional
    {
        return $this->at($this->keys->countBefore($element));
    }

    public function higher(mixed $element): Optional
    {
        return $this->at($this->keys->countUpTo($element));
    }

    public function headSet(mixed $to): static
    {
        return new static($this->keys->slice(0, $this->keys->countBefore($to)));
    }

    public function tailSet(mixed $from): static
    {
        return new static($this->keys->slice($this->keys->countBefore($from), count($this)));
    }

    public function subSet(mixed $from, mixed $to): static
    {
        return new static($this->keys->slice($this->keys->countBefore($from), $this->keys->countBefore($to)));
    }

    public function reversed(): static
    {
        return new static($this->keys->reversed());
    }

    /**
     * Sorts the elements of any iterable in a new structure. The first one of equal elements is kept.
     *
     * @param iterable<mixed> $elements
     * @param Comparator<mixed>|null $comparator
     */
    final protected static function sort(iterable $elements, ?Comparator $comparator): SortedKeys
    {
        $keys = new SortedKeys($comparator);
        $sorted = [];
        foreach ($elements as $element) {
            $sorted[] = $element;
        }
        usort($sorted, $keys->order());
        foreach ($sorted as $element) {
            $keys->append($element);
        }

        return $keys;
    }

    /**
     * Returns a copy of the structure to which the elements are added. An equal element that is already there is kept.
     *
     * @param iterable<mixed> $elements
     */
    final protected function union(iterable $elements): SortedKeys
    {
        $keys = clone $this->keys;
        foreach ($elements as $element) {
            if ($keys->find($element) === null) {
                $keys->add($element);
            }
        }

        return $keys;
    }

    /**
     * Returns a structure with the elements that are, or are not, equal to one of the given elements.
     *
     * @param iterable<mixed> $elements
     */
    final protected function matching(iterable $elements, bool $matches): SortedKeys
    {
        $found = [];
        foreach ($elements as $element) {
            $index = $this->keys->find($element);
            if ($index !== null) {
                $found[$index] = true;
            }
        }

        return $this->filter(static fn (int $index): bool => isset($found[$index]) === $matches);
    }

    /**
     * Returns a structure with the elements for which the callback returns true. It receives the index and the element.
     *
     * @param callable(int, E): bool $callback
     */
    final protected function filter(callable $callback): SortedKeys
    {
        $keys = $this->keys->slice(0, 0);
        foreach ($this->toArray() as $index => $element) {
            if ($callback($index, $element)) {
                $keys->append($element);
            }
        }

        return $keys;
    }

    final protected function assertNotEmpty(): void
    {
        if ($this->isEmpty()) {
            throw EmptyCollectionException::create();
        }
    }

    /**
     * @return Optional<E>
     */
    private function at(int $index): Optional
    {
        /** @var E|null $element */
        $element = $index >= 0 && $index < count($this) ? $this->keys->get($index) : null;

        return Optional::fromNullable($element);
    }
}
