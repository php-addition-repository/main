<?php

declare(strict_types=1);

namespace Par\Types;

use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;
use Par\Types\Exception\NoSuchElementException;
use Throwable;

/**
 * The outcome of something that can fail: a success with a result, or a failure with an error.
 *
 * The error can be any value. No method throws it, unless the caller asks for that with {@see self::orElseThrow()}.
 *
 * @template-covariant TResult
 * @template-covariant TError
 *
 * @implements Hashable<Result<mixed, mixed>>
 */
final readonly class Result implements Hashable
{
    /**
     * @param TResult|null $result Null on failure
     * @param TError|null $error Null on success
     */
    private function __construct(private bool $success, private mixed $result, private mixed $error)
    {
    }

    /**
     * Creates a success. The result may be null, for example for an action that returns nothing.
     *
     * @template T
     *
     * @param T $result
     *
     * @return self<T, never>
     */
    public static function success(mixed $result = null): self
    {
        return new self(true, $result, null);
    }

    /**
     * Creates a failure.
     *
     * @template T
     *
     * @param T $error
     *
     * @return self<never, T>
     */
    public static function failure(mixed $error): self
    {
        return new self(false, null, $error);
    }

    /**
     * Creates a success with the return value of the callback, or a failure with the exception that it throws.
     *
     * Only an instance of the given class becomes a failure. Everything else that the callback throws is not caught.
     *
     * @template T
     * @template TThrowable of Throwable
     *
     * @param class-string<TThrowable> $exceptionClass
     * @param callable(): T $callback
     *
     * @return self<T, TThrowable>
     */
    public static function catching(string $exceptionClass, callable $callback): self
    {
        try {
            return self::success($callback());
        } catch (Throwable $exception) {
            if ($exception instanceof $exceptionClass) {
                return self::failure($exception);
            }

            throw $exception;
        }
    }

    /**
     * Combines results into a success with an array of all their results, or a failure with the first error.
     *
     * The array has the keys of the iterable. When an iterator returns a key more than once, the last result is kept.
     * Iteration stops at the first failure.
     *
     * @template TKey of array-key
     * @template T
     * @template E
     *
     * @param iterable<TKey, self<T, E>> $results
     *
     * @return self<array<TKey, T>, E>
     */
    public static function all(iterable $results): self
    {
        $values = [];

        foreach ($results as $key => $result) {
            if ($result->isFailure()) {
                return self::failure($result->error());
            }

            $values[$key] = $result->result();
        }

        return self::success($values);
    }

    /**
     * Determines whether the other value is also a success with an equal result, or also a failure with an equal error.
     *
     * Results and errors are compared with {@see Values::equals()}.
     */
    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && $this->success === $other->success
            && Values::equals($this->result, $other->result)
            && Values::equals($this->error, $other->error);
    }

    /**
     * Returns a hash of the outcome and its result or error, made with {@see Values::hash()}.
     *
     * @throws UnhashableException when the result or error is equable but not hashable
     */
    public function hash(): int|string
    {
        return Values::hash([$this->success, $this->result, $this->error]);
    }

    /**
     * Determines whether this is a success, so that it has a result.
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Determines whether this is a failure, so that it has an error.
     */
    public function isFailure(): bool
    {
        return !$this->success;
    }

    /**
     * Returns the result.
     *
     * @return TResult
     *
     * @throws NoSuchElementException on failure
     */
    public function result(): mixed
    {
        if (!$this->success) {
            throw NoSuchElementException::missingResult();
        }

        /** @var TResult */
        return $this->result;
    }

    /**
     * Returns the error.
     *
     * @return TError
     *
     * @throws NoSuchElementException on success
     */
    public function error(): mixed
    {
        if ($this->success) {
            throw NoSuchElementException::missingError();
        }

        /** @var TError */
        return $this->error;
    }

    /**
     * Applies the mapper to the result. A failure keeps its error.
     *
     * @template T
     *
     * @param callable(TResult): T $mapper Only called on success
     *
     * @return self<T, TError>
     */
    public function map(callable $mapper): self
    {
        return $this->success ? self::success($mapper($this->result())) : self::failure($this->error());
    }

    /**
     * Applies the mapper to the error. A success keeps its result.
     *
     * @template T
     *
     * @param callable(TError): T $mapper Only called on failure
     *
     * @return self<TResult, T>
     */
    public function mapError(callable $mapper): self
    {
        return $this->success ? self::success($this->result()) : self::failure($mapper($this->error()));
    }

    /**
     * Returns what the mapper makes of the result, for a next step that can fail as well. A failure keeps its error.
     *
     * @template T
     * @template E
     *
     * @param callable(TResult): self<T, E> $mapper Only called on success
     *
     * @return self<T, TError|E>
     */
    public function flatMap(callable $mapper): self
    {
        return $this->success ? $mapper($this->result()) : self::failure($this->error());
    }

    /**
     * Calls the action with the result, and returns the same object.
     *
     * @param callable(TResult): mixed $action Only called on success, its return value is ignored
     *
     * @return $this
     */
    public function peekSuccess(callable $action): self
    {
        if ($this->success) {
            $action($this->result());
        }

        return $this;
    }

    /**
     * Calls the action with the error, and returns the same object.
     *
     * @param callable(TError): mixed $action Only called on failure, its return value is ignored
     *
     * @return $this
     */
    public function peekError(callable $action): self
    {
        if (!$this->success) {
            $action($this->error());
        }

        return $this;
    }

    /**
     * Returns the return value of the callback that fits the outcome.
     *
     * @template TOnSuccess
     * @template TOnFailure
     *
     * @param callable(TResult): TOnSuccess $onSuccess Only called on success
     * @param callable(TError): TOnFailure $onFailure Only called on failure
     *
     * @return TOnSuccess|TOnFailure
     */
    public function match(callable $onSuccess, callable $onFailure): mixed
    {
        return $this->success ? $onSuccess($this->result()) : $onFailure($this->error());
    }

    /**
     * Returns the result, or the default on failure.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TResult|TDefault
     */
    public function orElse(mixed $default): mixed
    {
        return $this->success ? $this->result() : $default;
    }

    /**
     * Returns the result, or what the supplier makes of the error on failure.
     *
     * @template TDefault
     *
     * @param callable(TError): TDefault $supplier Only called on failure
     *
     * @return TResult|TDefault
     */
    public function orElseGet(callable $supplier): mixed
    {
        return $this->success ? $this->result() : $supplier($this->error());
    }

    /**
     * Returns the result, or throws the exception that the supplier makes of the error on failure.
     *
     * @param callable(TError): Throwable $exceptionSupplier Only called on failure
     *
     * @return TResult
     *
     * @throws Throwable on failure
     */
    public function orElseThrow(callable $exceptionSupplier): mixed
    {
        return $this->success ? $this->result() : throw $exceptionSupplier($this->error());
    }

    /**
     * Returns an optional with the result. It is empty on failure, or when the result is null.
     *
     * @return Optional<TResult>
     */
    public function toOptional(): Optional
    {
        return $this->success ? Optional::fromNullable($this->result()) : Optional::empty();
    }
}
