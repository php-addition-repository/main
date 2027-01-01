<?php

declare(strict_types=1);

namespace Par\Types;

use Closure;
use Iterator;
use IteratorIterator;
use LogicException;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Types\Exception\NoSuchElementException;
use Throwable;

use function is_array;
use function is_callable;
use function key;

/**
 * A value that may be absent.
 *
 * Null always means absent, so a present value is never null. An optional cannot be serialized.
 *
 * @template-covariant TValue
 *
 * @implements Equable<Optional<mixed>>
 */
final readonly class Optional implements Equable
{
    /**
     * @var Closure(): Throwable
     */
    private Closure $exceptionSupplier;

    /**
     * @param TValue|null $value
     * @param (Closure(): Throwable)|null $exceptionSupplier Null for a {@see NoSuchElementException}
     */
    private function __construct(private mixed $value, ?Closure $exceptionSupplier = null)
    {
        $this->exceptionSupplier = $exceptionSupplier ?? NoSuchElementException::emptyOptional(...);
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
     * Contained values are compared with {@see Values::equals()}. The default exceptions are not compared.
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
     * Returns an optional with the same value, for which {@see self::get()} throws the exception from the supplier when it
     * is empty.
     *
     * The results of {@see self::map()} and {@see self::filter()} only keep the exception when you ask for it.
     *
     * @param callable(): Throwable $exceptionSupplier Only called when the exception is thrown
     *
     * @return self<TValue>
     */
    public function withDefaultException(callable $exceptionSupplier): self
    {
        return new self($this->value, $exceptionSupplier(...));
    }

    /**
     * Returns the value.
     *
     * @return TValue
     *
     * @throws NoSuchElementException|Throwable when the optional is empty: the exception that was set with
     *                                          {@see self::withDefaultException()}, or else a NoSuchElementException
     */
    public function get(): mixed
    {
        return $this->orElseThrow($this->exceptionSupplier);
    }

    /**
     * Applies the mapper to the value. The result is empty when this optional is empty or when the mapper returns null.
     *
     * @template TResult
     *
     * @param callable(TValue): (TResult|null) $mapper Only called when there is a value
     * @param bool|(callable(): Throwable) $exceptionSupplier The default exception of the result: false resets it to a
     *                                                        {@see NoSuchElementException}, true keeps the one of this
     *                                                        optional, and a callable sets another one
     *
     * @return self<TResult>
     */
    public function map(callable $mapper, bool|callable $exceptionSupplier = false): self
    {
        return new self(
            $this->value === null ? null : $mapper($this->value),
            $this->resolveExceptionSupplier($exceptionSupplier),
        );
    }

    /**
     * Keeps the value when it matches the predicate. The result is empty when this optional is empty or when the predicate
     * returns false.
     *
     * @param callable(TValue): bool $predicate Only called when there is a value
     * @param bool|(callable(): Throwable) $exceptionSupplier The default exception of the result: false resets it to a
     *                                                        {@see NoSuchElementException}, true keeps the one of this
     *                                                        optional, and a callable sets another one
     *
     * @return self<TValue>
     */
    public function filter(callable $predicate, bool|callable $exceptionSupplier = false): self
    {
        return new self(
            $this->value !== null && $predicate($this->value) ? $this->value : null,
            $this->resolveExceptionSupplier($exceptionSupplier),
        );
    }

    /**
     * Calls the action with the value, or does nothing when the optional is empty.
     *
     * @param callable(TValue): mixed $action Its return value is ignored
     */
    public function ifPresent(callable $action): void
    {
        if ($this->value !== null) {
            $action($this->value);
        }
    }

    /**
     * Calls the action with the value, or calls the empty action when the optional is empty.
     *
     * @param callable(TValue): mixed $action Its return value is ignored
     * @param callable(): mixed $emptyAction Its return value is ignored
     */
    public function ifPresentOrElse(callable $action, callable $emptyAction): void
    {
        if ($this->value !== null) {
            $action($this->value);
        } else {
            $emptyAction();
        }
    }

    /**
     * Returns the value, or the default when the optional is empty.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TValue|TDefault
     */
    public function orElse(mixed $default): mixed
    {
        return $this->value ?? $default;
    }

    /**
     * Returns the value, or the result of the supplier when the optional is empty.
     *
     * @template TDefault
     *
     * @param callable(): TDefault $supplier Only called when the optional is empty
     *
     * @return TValue|TDefault
     */
    public function orElseGet(callable $supplier): mixed
    {
        return $this->value ?? $supplier();
    }

    /**
     * Returns the value, or throws the exception from the supplier when the optional is empty.
     *
     * Use {@see self::get()} to throw the default exception of the optional.
     *
     * @param callable(): Throwable $exceptionSupplier Only called when the optional is empty
     *
     * @return TValue
     *
     * @throws Throwable when the optional is empty
     */
    public function orElseThrow(callable $exceptionSupplier): mixed
    {
        return $this->value ?? throw $exceptionSupplier();
    }

    /**
     * Blocks serialization, because the exception supplier is a closure, which PHP cannot serialize.
     *
     * @throws LogicException always
     */
    public function __serialize(): never
    {
        throw new LogicException('An optional cannot be serialized, serialize its value instead');
    }

    /**
     * Blocks unserialization, also of data that was serialized before it was blocked.
     *
     * @param array<mixed> $data
     *
     * @throws LogicException always
     */
    public function __unserialize(array $data): never
    {
        throw new LogicException('An optional cannot be unserialized');
    }

    /**
     * @param bool|(callable(): Throwable) $exceptionSupplier
     *
     * @return (Closure(): Throwable)|null
     */
    private function resolveExceptionSupplier(bool|callable $exceptionSupplier): ?Closure
    {
        if (is_callable($exceptionSupplier)) {
            return $exceptionSupplier(...);
        }

        return $exceptionSupplier ? $this->exceptionSupplier : null;
    }
}
