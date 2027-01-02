<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Seq;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use Par\Comparison\Values;
use TypeError;

use function count;
use function intdiv;

/**
 * Different values in the order of a comparator, which are found with a binary search. These are the elements of a sorted
 * set, or the keys of a sorted map.
 *
 * The comparator only decides the position. Values with the same position are compared with {@see Values::equals()}, and
 * keep the order in which they were added.
 *
 * @internal
 */
final class SortedKeys
{
    private Seq $keys;

    /**
     * @param Comparator<mixed>|null $comparator null for the default order, which can always be serialized
     */
    public function __construct(public readonly ?Comparator $comparator)
    {
        $this->keys = new Seq();
    }

    public function __clone()
    {
        // The extension shares the data between the two until one of them changes.
        $this->keys = clone $this->keys;
    }

    /**
     * @return Comparator<mixed>
     */
    public function order(): Comparator
    {
        return $this->comparator ?? Comparators::values();
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return count($this->keys);
    }

    public function get(int $index): mixed
    {
        return $this->keys->get($index);
    }

    /**
     * @return list<mixed>
     */
    public function toArray(): array
    {
        /** @var list<mixed> */
        return $this->keys->toArray();
    }

    /**
     * Returns the index of the equal key.
     *
     * @return int|null null when there is no such key
     */
    public function find(mixed $key): ?int
    {
        try {
            for ($index = $this->countBefore($key); $index < count($this->keys); $index++) {
                $candidate = $this->keys->get($index);
                if ($this->order()->compare($candidate, $key) !== Order::Equal) {
                    return null;
                }
                if (Values::equals($candidate, $key)) {
                    return $index;
                }
            }
        } catch (IncomparableException | TypeError) {
            // All keys can be compared with each other, so this one is not equal to any of them.
        }

        return null;
    }

    /**
     * Adds a key to its position. There must not be an equal one.
     *
     * @return int The index of the key
     *
     * @throws IncomparableException when the key cannot be compared with the others
     */
    public function add(mixed $key): int
    {
        $this->assertComparable($key);
        $index = $this->countUpTo($key);
        $this->keys->insert($index, $key);

        return $index;
    }

    /**
     * Adds a key to the end, unless there is an equal one. It must not come before the last key.
     *
     * This is faster than {@see self::add()} for keys that are sorted already.
     *
     * @return int The index of the key, or of the equal one
     */
    public function append(mixed $key): int
    {
        $this->assertComparable($key);
        for ($index = count($this->keys) - 1; $index >= 0; $index--) {
            $candidate = $this->keys->get($index);
            if ($this->order()->compare($candidate, $key) !== Order::Equal) {
                break;
            }
            if (Values::equals($candidate, $key)) {
                return $index;
            }
        }

        $this->keys->push($key);

        return count($this->keys) - 1;
    }

    public function removeAt(int $index): void
    {
        $this->keys->remove($index);
    }

    /**
     * Returns how many keys have a position before the given one.
     */
    public function countBefore(mixed $key): int
    {
        return $this->search($key, false);
    }

    /**
     * Returns how many keys have a position before the given one, or the same position.
     */
    public function countUpTo(mixed $key): int
    {
        return $this->search($key, true);
    }

    /**
     * Returns the keys from one index up to, but not including, another. There are none when the second is not greater.
     */
    public function slice(int $from, int $to): self
    {
        $copy = clone $this;
        $copy->keys = $to > $from ? $this->keys->slice($from, $to - $from) : new Seq();

        return $copy;
    }

    public function reversed(): self
    {
        $copy = new self($this->order()->reversed());
        $copy->keys = $this->keys->reversed();

        return $copy;
    }

    private function search(mixed $key, bool $includeSamePosition): int
    {
        $order = $this->order();
        $low = 0;
        $high = count($this->keys);
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            $position = $order->compare($this->keys->get($middle), $key);
            if ($position === Order::Lesser || ($includeSamePosition && $position === Order::Equal)) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        return $low;
    }

    /**
     * Nothing else compares the first key, so without this check no other key could be added after it.
     */
    private function assertComparable(mixed $key): void
    {
        if ($this->keys->isEmpty()) {
            $this->order()->compare($key, $key);
        }
    }
}
