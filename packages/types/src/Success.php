<?php

declare(strict_types=1);

namespace Par\Types;

use Par\Comparison\Equable;
use Par\Comparison\Values;

/**
 * A result of something that succeeded. Create it with {@see Result::success()}.
 *
 * @template-covariant TResult
 * @template-covariant TError
 *
 * @extends Result<TResult, TError>
 */
final readonly class Success extends Result
{
    /**
     * @param TResult $result
     */
    protected function __construct(private mixed $result)
    {
    }

    /**
     * Returns the result.
     *
     * @return TResult
     */
    public function result(): mixed
    {
        return $this->result;
    }

    /**
     * Determines whether the other value is a success with an equal result.
     *
     * The results are compared with {@see Values::equals()}.
     */
    public function equals(?Equable $other): bool
    {
        return $other instanceof self && Values::equals($this->result, $other->result);
    }

    public function isSuccess(): bool
    {
        return true;
    }

    public function isFailure(): bool
    {
        return false;
    }

    public function map(callable $mapper): Result
    {
        return self::success($mapper($this->result));
    }

    public function mapError(callable $mapper): Result
    {
        return $this;
    }

    public function flatMap(callable $mapper): Result
    {
        return $mapper($this->result);
    }

    public function peekSuccess(callable $action): static
    {
        $action($this->result);

        return $this;
    }

    public function peekError(callable $action): static
    {
        return $this;
    }

    public function match(callable $onSuccess, callable $onFailure): mixed
    {
        return $onSuccess($this->result);
    }

    public function orElse(mixed $default): mixed
    {
        return $this->result;
    }

    public function orElseGet(callable $supplier): mixed
    {
        return $this->result;
    }

    public function orElseThrow(callable $exceptionSupplier): mixed
    {
        return $this->result;
    }

    public function toOptional(): Optional
    {
        return Optional::fromNullable($this->result);
    }
}
