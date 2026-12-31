<?php

declare(strict_types=1);

namespace Par\Types;

use Iterator;
use IteratorIterator;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Types\Exception\NoSuchElementException;

use function is_array;
use function key;

/**
 * A value that may be absent.
 *
 * Null always means absent, so a present value is never null.
 *
 * @template-covariant TValue
 *
 * @implements Equable<Optional<mixed>>
 */
final readonly class Optional implements Equable
{
    /**
     * @param TValue|null $value
     */
    private function __construct(private mixed $value)
    {
    }

    /**
     * Creates an optional without a value.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return new self(null);
    }

    /**
     * Creates an optional with the value, or an empty optional when the value is null.
     *
     * @template T
     *
     * @param T|null $value
     *
     * @return self<T>
     */
    public static function fromNullable(mixed $value): self
    {
        return new self($value);
    }

    /**
     * Creates an optional with the current item of the iterable, or an empty optional when there is no current item or it
     * is null.
     *
     * The current item is the one at the internal pointer of an array or the position of an iterator, which is the first
     * item unless the iterable was moved. The iterable is not moved, but a generator that has not started yet runs to its
     * first yield. An iterator aggregate is asked for its iterator, which is rewound to the first item.
     *
     * @template T
     *
     * @param iterable<T|null> $iterable
     *
     * @return self<T>
     */
    public static function fromCurrent(iterable $iterable): self
    {
        if (is_array($iterable)) {
            $key = key($iterable);

            return new self($key === null ? null : $iterable[$key]);
        }

        if (!$iterable instanceof Iterator) {
            $iterable = new IteratorIterator($iterable);
            $iterable->rewind();
        }

        return new self($iterable->valid() ? $iterable->current() : null);
    }

    /**
     * Determines whether the other value is an optional that is also empty, or that contains an equal value.
     *
     * Contained values are compared with {@see Values::equals()}.
     */
    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && $this->isPresent() === $other->isPresent()
            && Values::equals($this->value, $other->value);
    }

    /**
     * Determines whether there is a value.
     */
    public function isPresent(): bool
    {
        return $this->value !== null;
    }

    /**
     * Determines whether there is no value.
     */
    public function isEmpty(): bool
    {
        return $this->value === null;
    }

    /**
     * Returns the value.
     *
     * @return TValue
     *
     * @throws NoSuchElementException when the optional is empty
     */
    public function get(): mixed
    {
        return $this->value ?? throw NoSuchElementException::emptyOptional();
    }
}
