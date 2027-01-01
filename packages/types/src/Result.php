<?php

declare(strict_types=1);

namespace Par\Types;

use Par\Comparison\Equable;
use Throwable;

/**
 * The outcome of something that can fail: a {@see Success} with a result, or a {@see Failure} with an error.
 *
 * The error can be any value. No method throws it, unless the caller asks for that with {@see self::orElseThrow()}.
 *
 * @template-covariant TResult
 * @template-covariant TError
 *
 * @implements Equable<Result<mixed, mixed>>
 *
 * @phpstan-sealed Success|Failure
 */
abstract readonly class Result implements Equable
{
    /**
     * Creates a success. The result may be null, for example for an action that returns nothing.
     *
     * @template T
     *
     * @param T $result
     *
     * @return Success<T, never>
     */
    public static function success(mixed $result = null): Success
    {
        return new Success($result);
    }

    /**
     * Creates a failure.
     *
     * @template T
     *
     * @param T $error
     *
     * @return Failure<never, T>
     */
    public static function failure(mixed $error): Failure
    {
        return new Failure($error);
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
     * Determines whether this is a success, so that it has a result.
     *
     * @phpstan-assert-if-true Success<TResult, TError> $this
     * @phpstan-assert-if-false Failure<TResult, TError> $this
     */
    abstract public function isSuccess(): bool;

    /**
     * Determines whether this is a failure, so that it has an error.
     *
     * @phpstan-assert-if-true Failure<TResult, TError> $this
     * @phpstan-assert-if-false Success<TResult, TError> $this
     */
    abstract public function isFailure(): bool;

    /**
     * Applies the mapper to the result. A failure keeps its error.
     *
     * @template T
     *
     * @param callable(TResult): T $mapper Only called on success
     *
     * @return self<T, TError>
     */
    abstract public function map(callable $mapper): self;

    /**
     * Applies the mapper to the error. A success keeps its result.
     *
     * @template T
     *
     * @param callable(TError): T $mapper Only called on failure
     *
     * @return self<TResult, T>
     */
    abstract public function mapError(callable $mapper): self;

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
    abstract public function flatMap(callable $mapper): self;

    /**
     * Calls the action with the result, and returns the same object.
     *
     * @param callable(TResult): mixed $action Only called on success, its return value is ignored
     *
     * @return $this
     */
    abstract public function peekSuccess(callable $action): static;

    /**
     * Calls the action with the error, and returns the same object.
     *
     * @param callable(TError): mixed $action Only called on failure, its return value is ignored
     *
     * @return $this
     */
    abstract public function peekError(callable $action): static;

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
    abstract public function match(callable $onSuccess, callable $onFailure): mixed;

    /**
     * Returns the result, or the default on failure.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TResult|TDefault
     */
    abstract public function orElse(mixed $default): mixed;

    /**
     * Returns the result, or what the supplier makes of the error on failure.
     *
     * @template TDefault
     *
     * @param callable(TError): TDefault $supplier Only called on failure
     *
     * @return TResult|TDefault
     */
    abstract public function orElseGet(callable $supplier): mixed;

    /**
     * Returns the result, or throws the exception that the supplier makes of the error on failure.
     *
     * @param callable(TError): Throwable $exceptionSupplier Only called on failure
     *
     * @return TResult
     *
     * @throws Throwable on failure
     */
    abstract public function orElseThrow(callable $exceptionSupplier): mixed;

    /**
     * Returns an optional with the result. It is empty on failure, or when the result is null.
     *
     * @return Optional<TResult>
     */
    abstract public function toOptional(): Optional;
}
