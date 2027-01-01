<?php

declare(strict_types=1);

namespace Par\Types\Tests\Types;

use JsonException;
use LogicException;
use Par\Comparison\Equable;
use Par\Types\Optional;
use Par\Types\Result;

use function PHPStan\Testing\assertType;

/**
 * @param Result<int|string, LogicException|JsonException> $result
 */
function acceptsWiderResult(Result $result): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param Result<string, LogicException> $result
 * @param callable(string): Result<int, JsonException> $next
 * @param array<string, Result<int, LogicException>> $results
 * @param Optional<string> $optional
 */
function resultTypes(
    Result $result,
    callable $next,
    array $results,
    Optional $optional,
    LogicException $error,
    ?Equable $other,
): void {
    assertType('Par\Types\Success<string, never>', Result::success('a' . random_int(1, 9)));
    assertType('Par\Types\Success<null, never>', Result::success());
    assertType('Par\Types\Failure<never, LogicException>', Result::failure($error));
    assertType(
        'Par\Types\Result<int<1, 9>, JsonException>',
        Result::catching(JsonException::class, static fn (): int => random_int(1, 9)),
    );
    assertType('Par\Types\Result<array<string, int>, LogicException>', Result::all($results));
    assertType('Par\Types\Result<string, LogicException>', $optional->toResult(static fn () => $error));

    acceptsWiderResult($result);
    acceptsWiderResult(Result::success(1));
    acceptsWiderResult(Result::failure($error));

    assertType(
        'Par\Types\Result<string, LogicException>',
        $result->peekSuccess(static function ($value): void {
            assertType('string', $value);
        })->peekError(static function ($error): void {
            assertType('LogicException', $error);
        }),
    );

    if ($result->isSuccess()) {
        assertType('string', $result->result());
    } else {
        assertType('LogicException', $result->error());
    }
    if ($result->isFailure()) {
        assertType('LogicException', $result->error());
    } else {
        assertType('string', $result->result());
    }
    if ($result->equals($other)) {
        assertType('Par\Types\Result<mixed, mixed>', $other);
    }

    assertType('Par\Types\Result<int<0, max>, LogicException>', $result->map(strlen(...)));
    assertType(
        'Par\Types\Result<string, int>',
        $result->mapError(static fn (LogicException $error): int => $error->getLine()),
    );
    assertType('Par\Types\Result<int, JsonException|LogicException>', $result->flatMap($next));
    assertType(
        'int|string',
        $result->match(
            static fn (string $value): string => $value,
            static fn (LogicException $error): int => $error->getLine(),
        ),
    );
    assertType('string|null', $result->orElse(null));
    assertType('int|string', $result->orElseGet(static fn (LogicException $error): int => $error->getLine()));
    assertType('string', $result->orElseThrow(static fn (LogicException $error): LogicException => $error));
    assertType('Par\Types\Optional<string>', $result->toOptional());
}
