<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Seq;
use Par\Collections\Exception\IndexOutOfBoundsException;
use Par\Collections\Internal\SeqSequence;
use Par\Comparison\Comparator;

use function array_values;
use function count;
use function usort;

/**
 * A sequence that can be changed. Adding and removing elements is fast at both ends.
 *
 * @template E
 *
 * @extends SeqSequence<E>
 * @implements MutableSequence<E>
 */
final class ArrayList extends SeqSequence implements MutableSequence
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

    public function add(mixed $element): bool
    {
        $this->elements->push($element);

        return true;
    }

    public function addAll(iterable $elements): bool
    {
        // Copied first, so that nothing is added when the iterable throws an exception.
        $added = self::copy($elements);
        foreach ($added as $element) {
            $this->elements->push($element);
        }

        return !$added->isEmpty();
    }

    public function remove(mixed $element): bool
    {
        $index = $this->indexOf($element);
        if ($index === null) {
            return false;
        }

        $this->elements->remove($index);

        return true;
    }

    public function removeAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, false));
    }

    public function removeIf(callable $predicate): bool
    {
        return $this->replaceWith(
            $this->elements->filter(static fn (mixed $element): bool => !$predicate($element))
        );
    }

    public function retainAll(iterable $elements): bool
    {
        return $this->replaceWith($this->matching($elements, true));
    }

    public function clear(): void
    {
        $this->elements = new Seq();
    }

    public function set(int $index, mixed $element): void
    {
        $this->assertIndex($index);
        $this->elements->set($index, $element);
    }

    public function insert(int $index, mixed $element): void
    {
        if ($index < 0 || $index > count($this)) {
            throw IndexOutOfBoundsException::forIndex($index, count($this));
        }

        $this->elements->insert($index, $element);
    }

    public function removeAt(int $index): mixed
    {
        $this->assertIndex($index);

        return $this->elements->remove($index);
    }

    public function addFirst(mixed $element): void
    {
        $this->elements->unshift($element);
    }

    public function addLast(mixed $element): void
    {
        $this->elements->push($element);
    }

    public function removeFirst(): mixed
    {
        $this->assertNotEmpty();

        return $this->elements->shift();
    }

    public function removeLast(): mixed
    {
        $this->assertNotEmpty();

        return $this->elements->pop();
    }

    public function sort(Comparator $comparator): void
    {
        // Ds\Seq::sort() does not promise to keep the order of elements with the same position, but usort() does.
        $elements = $this->toArray();
        usort($elements, $comparator);
        $this->elements = new Seq($elements);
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
     * @return ImmutableArrayList<E>
     */
    public function toImmutable(): ImmutableArrayList
    {
        return new ImmutableArrayList(clone $this->elements);
    }

    private function replaceWith(Seq $elements): bool
    {
        $changed = count($elements) !== count($this);
        $this->elements = $elements;

        return $changed;
    }
}
