<?php

declare(strict_types=1);

namespace Par\Types\Tests;

use DateTimeImmutable;
use DivisionByZeroError;
use Generator;
use JsonException;
use LogicException;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;
use Par\Types\Exception\NoSuchElementException;
use Par\Types\Optional;
use Par\Types\Result;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[CoversClass(Result::class)]
#[CoversClass(NoSuchElementException::class)]
#[CoversClass(Optional::class)]
final class ResultTest extends TestCase
{
    #[DataProvider('provideValues')]
    public function testSuccessHasAResult(mixed $value): void
    {
        self::assertIsSuccess($value, Result::success($value));
    }

    #[DataProvider('provideValues')]
    public function testFailureHasAnError(mixed $value): void
    {
        self::assertIsFailure($value, Result::failure($value));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'string' => ['value'];
        yield 'false' => [false];
        yield 'null' => [null];
        yield 'enum' => [Problem::Invalid];
        yield 'exception' => [new LogicException()];
        yield 'object' => [new stdClass()];
        yield 'result' => [Result::failure('nested')];
    }

    public function testResultThrowsOnFailure(): void
    {
        $this->expectException(NoSuchElementException::class);
        $this->expectExceptionMessage('Unable to get the result of a failure');

        // The error is an exception, but must not be thrown itself.
        Result::failure(new LogicException())->result();
    }

    public function testErrorThrowsOnSuccess(): void
    {
        $this->expectException(NoSuchElementException::class);
        $this->expectExceptionMessage('Unable to get the error of a success');

        Result::success()->error();
    }

    public function testSuccessWithoutArgumentContainsNull(): void
    {
        self::assertIsSuccess(null, Result::success());
    }

    public function testCatchingReturnsTheReturnValue(): void
    {
        self::assertIsSuccess(1, Result::catching(JsonException::class, static fn (): int => 1));
    }

    public function testCatchingReturnsAMatchingException(): void
    {
        $exception = new JsonException();
        $throw = static fn () => throw $exception;

        self::assertIsFailure($exception, Result::catching(JsonException::class, $throw));
        self::assertIsFailure($exception, Result::catching(\Exception::class, $throw));
    }

    public function testCatchingDoesNotCatchAnotherException(): void
    {
        $this->expectException(DivisionByZeroError::class);

        Result::catching(JsonException::class, static fn (): int => intdiv(1, 0));
    }

    public function testAllCombinesTheResultsWithTheirKeys(): void
    {
        /** @var list<Result<int, Problem>> $none */
        $none = [];

        self::assertIsSuccess([], Result::all($none));
        self::assertIsSuccess(['a' => 1, 'b' => null], Result::all(['a' => Result::success(1), 'b' => Result::success()]));
    }

    public function testAllStopsAtTheFirstFailure(): void
    {
        $results = (static function (): Generator {
            yield self::succeed(1);
            yield self::fails();

            self::neverCalled();
        })();

        self::assertIsFailure(Problem::Invalid, Result::all($results));
    }

    public function testMapTransformsOnlyAResult(): void
    {
        self::assertIsSuccess(5, self::succeed('value')->map(strlen(...)));
        self::assertIsSuccess(null, self::succeed('value')->map(static fn (): ?string => null));
        self::assertIsFailure(Problem::Invalid, self::fails()->map(self::neverCalled(...)));
    }

    public function testMapErrorTransformsOnlyAnError(): void
    {
        $name = static fn (Problem $problem): string => $problem->name;

        self::assertIsFailure('Invalid', self::fails()->mapError($name));
        self::assertIsSuccess('value', self::succeed('value')->mapError(self::neverCalled(...)));
    }

    public function testFlatMapReturnsTheNextResult(): void
    {
        $next = Result::success(5);
        $failure = Result::failure('next');

        self::assertSame($next, self::succeed('value')->flatMap(static fn (string $value): Result => $next));
        self::assertSame($failure, self::succeed('value')->flatMap(static fn (string $value): Result => $failure));
        self::assertIsFailure(Problem::Invalid, self::fails()->flatMap(static fn (): Result => self::succeed(self::neverCalled())));
    }

    public function testPeekCallsTheActionThatFitsAndReturnsTheSameObject(): void
    {
        $received = [];
        $action = static function (mixed $value) use (&$received): void {
            $received[] = $value;
        };
        $success = self::succeed('value');
        $failure = self::fails();

        self::assertSame($success, $success->peekSuccess($action)->peekError(self::neverCalled(...)));
        self::assertSame($failure, $failure->peekError($action)->peekSuccess(self::neverCalled(...)));
        self::assertSame(['value', Problem::Invalid], $received);
    }

    public function testMatchCallsTheCallbackThatFits(): void
    {
        $name = static fn (Problem $problem): string => $problem->name;

        self::assertSame(5, self::succeed('value')->match(strlen(...), self::neverCalled(...)));
        self::assertSame('Invalid', self::fails()->match(self::neverCalled(...), $name));
    }

    public function testFallbacksAreNotUsedOnSuccess(): void
    {
        // Null is a result, so a fallback must not replace it.
        foreach (['value', null] as $value) {
            $success = self::succeed($value);

            self::assertSame($value, $success->orElse('default'));
            self::assertSame($value, $success->orElseGet(self::neverCalled(...)));
            self::assertSame($value, $success->orElseThrow(self::neverCalled(...)));
        }
    }

    public function testFallbacksAreUsedOnFailure(): void
    {
        self::assertSame('default', self::fails()->orElse('default'));
        self::assertSame('Invalid', self::fails()->orElseGet(static fn (Problem $problem): string => $problem->name));
    }

    public function testOrElseThrowThrowsTheSuppliedExceptionOnFailure(): void
    {
        $this->expectExceptionObject(new RuntimeException('Invalid'));

        self::fails()->orElseThrow(static fn (Problem $problem): RuntimeException => new RuntimeException($problem->name));
    }

    public function testToOptionalDropsTheError(): void
    {
        self::assertSame('value', self::succeed('value')->toOptional()->get());
        self::assertTrue(self::succeed(null)->toOptional()->isEmpty());
        self::assertTrue(self::fails()->toOptional()->isEmpty());
    }

    public function testAnOptionalBecomesAResult(): void
    {
        self::assertIsSuccess(false, Optional::fromNullable(false)->toResult(self::neverCalled(...)));
        self::assertIsFailure(
            Problem::Invalid,
            Optional::fromNullable(null)->toResult(static fn (): Problem => Problem::Invalid),
        );
    }

    /**
     * @param Result<mixed, mixed> $result
     */
    #[DataProvider('provideResultPairs')]
    public function testEqualsComparesTheOutcomeAndItsValue(Result $result, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $result->equals($other));
        self::assertSame($expected, Values::equals($result, $other));
        self::assertSame($expected, Values::equals($other, $result));
    }

    /**
     * @return iterable<string, array{Result<mixed, mixed>, Equable|null, bool}>
     */
    public static function provideResultPairs(): iterable
    {
        $date = '2026-01-01 12:00:00 UTC';

        yield 'same result' => [Result::success(1), Result::success(1), true];
        yield 'different results' => [Result::success(1), Result::success('1'), false];
        yield 'equal results' => [
            Result::success(new DateTimeImmutable($date)),
            Result::success(new DateTimeImmutable($date)),
            true,
        ];
        yield 'same error' => [Result::failure(Problem::Invalid), Result::failure(Problem::Invalid), true];
        yield 'different errors' => [Result::failure(Problem::Invalid), Result::failure(Problem::Missing), false];
        yield 'separate exceptions' => [
            Result::failure(new LogicException()),
            Result::failure(new LogicException()),
            false,
        ];
        yield 'success and failure' => [Result::success(1), Result::failure(1), false];
        yield 'success and null' => [Result::success(), null, false];
        yield 'success and optional' => [Result::success(1), Optional::fromNullable(1), false];
    }

    public function testEqualResultsHaveTheSameHash(): void
    {
        $date = '2026-01-01 12:00:00 UTC';

        self::assertSame(
            Result::success(new DateTimeImmutable($date))->hash(),
            Values::hash(Result::success(new DateTimeImmutable($date))),
        );
        self::assertSame(Result::failure(Problem::Invalid)->hash(), Result::failure(Problem::Invalid)->hash());
        self::assertNotSame(Result::success(1)->hash(), Result::failure(1)->hash());
    }

    public function testAResultWithAnUnhashableErrorHasNoHash(): void
    {
        $error = new class () implements Equable {
            public function equals(?Equable $other): bool
            {
                return $other instanceof self;
            }
        };

        $this->expectException(UnhashableException::class);

        Result::failure($error)->hash();
    }

    public function testASerializedResultIsEqualAfterwards(): void
    {
        foreach ([Result::success([1, 'a']), Result::failure(Problem::Invalid)] as $result) {
            $restored = unserialize(serialize($result));

            self::assertInstanceOf(Result::class, $restored);
            self::assertTrue($result->equals($restored));
        }
    }

    /**
     * Unlike Result::success(), its type tells PHPStan that it could have been a failure.
     *
     * @template T
     *
     * @param T $value
     *
     * @return Result<T, Problem>
     */
    private static function succeed(mixed $value): Result
    {
        return Result::success($value);
    }

    /**
     * @return Result<string, Problem>
     */
    private static function fails(): Result
    {
        return Result::failure(Problem::Invalid);
    }

    private static function neverCalled(): never
    {
        self::fail('This callback must not be called.');
    }

    /**
     * @param Result<mixed, mixed> $result
     */
    private static function assertIsSuccess(mixed $expected, Result $result): void
    {
        self::assertFalse($result->isFailure());
        self::assertTrue($result->isSuccess());
        self::assertSame($expected, $result->result());
    }

    /**
     * @param Result<mixed, mixed> $result
     */
    private static function assertIsFailure(mixed $expected, Result $result): void
    {
        self::assertFalse($result->isSuccess());
        self::assertTrue($result->isFailure());
        self::assertSame($expected, $result->error());
    }
}

enum Problem
{
    case Invalid;
    case Missing;
}
