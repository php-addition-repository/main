<?php

declare(strict_types=1);

namespace Par\Types;

use Par\Comparison\Equable;
use Par\Comparison\Values;

/**
 * An error of something that failed. Create it with {@see Result::failure()}.
 *
 * @template-covariant TResult
 * @template-covariant TError
 *
 * @extends Result<TResult, TError>
 */
final readonly class Failure extends Result
{
    /**
     * @param TError $error
     */
    protected function __construct(private mixed $error)
    {
    }

    /**
     * Returns the error.
     *
     * @return TError
     */
    public function error(): mixed
    {
        return $this->error;
    }

    /**
     * Determines whether the other value is a failure with an equal error.
     *
     * The errors are compared with {@see Values::equals()}.
     */
    public function equals(?Equable $other): bool
    {
        return $other instanceof self && Values::equals($this->error, $other->error);
    }

    public function isSuccess(): bool
    {
        return false;
    }

    public function isFailure(): bool
    {
        return true;
    }

    public function map(callable $mapper): Result
    {
        return $this;
    }

    public function mapError(callable $mapper): Result
    {
        return self::failure($mapper($this->error));
    }

    public function flatMap(callable $mapper): Result
    {
        return $this;
    }

    public function peekSuccess(callable $action): static
    {
        return $this;
    }

    public function peekError(callable $action): static
    {
        $action($this->error);

        return $this;
    }

    public function match(callable $onSuccess, callable $onFailure): mixed
    {
        return $onFailure($this->error);
    }

    public function orElse(mixed $default): mixed
    {
        return $default;
    }

    public function orElseGet(callable $supplier): mixed
    {
        return $supplier($this->error);
    }

    public function orElseThrow(callable $exceptionSupplier): never
    {
        throw $exceptionSupplier($this->error);
    }

    public function toOptional(): Optional
    {
        return Optional::empty();
    }
}
