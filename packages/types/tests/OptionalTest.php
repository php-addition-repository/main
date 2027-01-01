<?php

declare(strict_types=1);

namespace Par\Types\Tests;

use ArrayIterator;
use ArrayObject;
use DateTimeImmutable;
use Generator;
use IteratorAggregate;
use IteratorIterator;
use LogicException;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Types\Exception\NoSuchElementException;
use Par\Types\Optional;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Traversable;

#[CoversClass(Optional::class)]
#[CoversClass(NoSuchElementException::class)]
final class OptionalTest extends TestCase
{
    public function testEmptyHasNoValue(): void
    {
        self::assertIsEmpty(Optional::empty());
    }

    public function testNullIsEmpty(): void
    {
        self::assertIsEmpty(Optional::fromNullable(null));
    }

    public function testGetThrowsWhenEmpty(): void
    {
        $this->expectException(NoSuchElementException::class);
        $this->expectExceptionMessage('Unable to get a value from an empty optional');

        Optional::fromNullable(null)->get();
    }

    #[DataProvider('provideValues')]
    public function testEveryOtherValueIsPresent(mixed $value): void
    {
        self::assertContainsValue($value, Optional::fromNullable($value));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'string' => ['value'];
        yield 'empty string' => [''];
        yield 'zero' => [0];
        yield 'false' => [false];
        yield 'empty array' => [[]];
        yield 'object' => [new stdClass()];
        yield 'empty optional' => [Optional::empty()];
    }

    public function testFromCurrentUsesTheFirstItemOfAnUnmovedIterable(): void
    {
        self::assertContainsValue('a', Optional::fromCurrent(['a', 'b']));
        self::assertContainsValue('a', Optional::fromCurrent(['key' => 'a']));
        self::assertContainsValue('a', Optional::fromCurrent(new ArrayIterator(['a', 'b'])));
        self::assertContainsValue('a', Optional::fromCurrent(new ArrayObject(['a', 'b'])));
        self::assertContainsValue('a', Optional::fromCurrent(self::generate('a', 'b')));
    }

    public function testFromCurrentUsesTheCurrentItemOfAMovedIterable(): void
    {
        $array = ['a', 'b'];
        next($array);
        $iterator = new ArrayIterator(['a', 'b']);
        $iterator->next();
        $generator = self::generate('a', 'b');
        $generator->next();

        self::assertContainsValue('b', Optional::fromCurrent($array));
        self::assertContainsValue('b', Optional::fromCurrent($iterator));
        self::assertContainsValue('b', Optional::fromCurrent($generator));
    }

    public function testFromCurrentIsEmptyWithoutCurrentItem(): void
    {
        $array = ['a'];
        next($array);
        $iterator = new ArrayIterator(['a']);
        $iterator->next();

        self::assertIsEmpty(Optional::fromCurrent([]));
        self::assertIsEmpty(Optional::fromCurrent($array));
        self::assertIsEmpty(Optional::fromCurrent(new ArrayIterator([])));
        self::assertIsEmpty(Optional::fromCurrent($iterator));
        self::assertIsEmpty(Optional::fromCurrent(new ArrayObject([])));
        self::assertIsEmpty(Optional::fromCurrent(self::generate()));
    }

    public function testFromCurrentDistinguishesNullFromFalse(): void
    {
        self::assertIsEmpty(Optional::fromCurrent([null, 'b']));
        self::assertIsEmpty(Optional::fromCurrent(self::generate(null, 'b')));
        self::assertContainsValue(false, Optional::fromCurrent([false]));
        self::assertContainsValue(false, Optional::fromCurrent(self::generate(false)));
    }

    public function testFromCurrentDoesNotMoveAnIterator(): void
    {
        $generator = (static function (): Generator {
            yield 'a';

            throw new LogicException('The generator must not run beyond the current item.');
        })();

        self::assertContainsValue('a', Optional::fromCurrent($generator));
        self::assertContainsValue('a', Optional::fromCurrent($generator));
    }

    public function testFromCurrentResolvesNestedAggregatesAndRewindsTheirIterator(): void
    {
        // An IteratorIterator has no valid position until it is rewound.
        $inner = self::aggregate(new IteratorIterator(new ArrayIterator(['a', 'b'])));

        self::assertContainsValue('a', Optional::fromCurrent(self::aggregate($inner)));
    }

    /**
     * @param Optional<mixed> $optional
     */
    #[DataProvider('provideOptionalPairs')]
    public function testEqualsComparesPresenceAndValue(Optional $optional, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $optional->equals($other));
        self::assertSame($expected, Values::equals($optional, $other));
        self::assertSame($expected, Values::equals($other, $optional));
    }

    /**
     * @return iterable<string, array{Optional<mixed>, Equable|null, bool}>
     */
    public static function provideOptionalPairs(): iterable
    {
        $empty = Optional::empty();
        $one = Optional::fromNullable(1);
        $date = '2026-01-01 12:00:00 UTC';

        yield 'both empty' => [$empty, Optional::fromNullable(null), true];
        yield 'empty and present' => [$empty, $one, false];
        yield 'empty and false' => [$empty, Optional::fromNullable(false), false];
        yield 'same value' => [$one, Optional::fromNullable(1), true];
        yield 'different values' => [$one, Optional::fromNullable(2), false];
        yield 'different types' => [$one, Optional::fromNullable('1'), false];
        yield 'equal equables' => [
            Optional::fromNullable(new Name('a')),
            Optional::fromNullable(new Name('a')),
            true,
        ];
        yield 'unequal equables' => [
            Optional::fromNullable(new Name('a')),
            Optional::fromNullable(new Name('b')),
            false,
        ];
        yield 'equal date-times' => [
            Optional::fromNullable(new DateTimeImmutable($date)),
            Optional::fromNullable(new DateTimeImmutable($date)),
            true,
        ];
        yield 'separate ordinary objects' => [
            Optional::fromNullable(new stdClass()),
            Optional::fromNullable(new stdClass()),
            false,
        ];
        yield 'equal nested optionals' => [
            Optional::fromNullable($one),
            Optional::fromNullable(Optional::fromNullable(1)),
            true,
        ];
        yield 'empty and nested empty' => [$empty, Optional::fromNullable($empty), false];
        yield 'empty and null' => [$empty, null, false];
        yield 'present and null' => [$one, null, false];
        yield 'empty and another equable' => [$empty, new Name('a'), false];
        yield 'present and its own value' => [Optional::fromNullable(new Name('a')), new Name('a'), false];
    }

    public function testMapTransformsTheValue(): void
    {
        self::assertContainsValue(5, Optional::fromNullable('value')->map(strlen(...)));
        self::assertContainsValue(false, Optional::fromNullable('value')->map(is_numeric(...)));
    }

    public function testMapIsEmptyWhenTheMapperReturnsNull(): void
    {
        self::assertIsEmpty(Optional::fromNullable('value')->map(static fn (string $value): ?string => null));
    }

    public function testMapDoesNotFlattenOptionals(): void
    {
        $inner = Optional::fromNullable('inner');

        self::assertContainsValue($inner, Optional::fromNullable('value')->map(static fn (): Optional => $inner));
    }

    public function testFilterKeepsOnlyAMatchingValue(): void
    {
        self::assertContainsValue(2, Optional::fromNullable(2)->filter(static fn (int $value): bool => $value > 1));
        self::assertIsEmpty(Optional::fromNullable(1)->filter(static fn (int $value): bool => $value > 1));
        self::assertContainsValue(false, Optional::fromNullable(false)->filter(static fn (): bool => true));
    }

    public function testCallbacksReceiveAPresentValue(): void
    {
        $received = [];
        $action = static function (mixed $value) use (&$received): void {
            $received[] = $value;
        };

        Optional::fromNullable('a')->ifPresent($action);
        Optional::fromNullable(false)->ifPresent($action);
        Optional::fromNullable('b')->ifPresentOrElse($action, self::neverCalled(...));

        self::assertSame(['a', false, 'b'], $received);
    }

    public function testIfPresentOrElseCallsTheEmptyActionOnceWhenEmpty(): void
    {
        $calls = 0;

        Optional::empty()->ifPresentOrElse(self::neverCalled(...), static function () use (&$calls): void {
            $calls++;
        });

        self::assertSame(1, $calls);
    }

    public function testNoValueCallbackRunsWhenEmpty(): void
    {
        $empty = Optional::empty();
        $empty->ifPresent(self::neverCalled(...));

        self::assertIsEmpty($empty->map(self::neverCalled(...)));
        self::assertIsEmpty($empty->filter(self::neverCalled(...)));
    }

    public function testFallbacksAreNotUsedWhenPresent(): void
    {
        // False is a present value, so a fallback must not replace it.
        $optional = Optional::fromNullable(false);

        self::assertFalse($optional->orElse('default'));
        self::assertFalse($optional->orElseGet(self::neverCalled(...)));
        self::assertFalse($optional->orElseThrow(self::neverCalled(...)));
    }

    public function testFallbacksAreUsedWhenEmpty(): void
    {
        self::assertSame('default', self::emptyString()->orElse('default'));
        self::assertNull(self::emptyString()->orElse(null));
        self::assertSame('supplied', self::emptyString()->orElseGet(static fn (): string => 'supplied'));
        self::assertNull(self::emptyString()->orElseGet(static fn (): null => null));
    }

    public function testOrElseThrowThrowsTheSuppliedExceptionWhenEmpty(): void
    {
        $exception = new LogicException('No user');

        try {
            self::emptyString()->orElseThrow(static fn (): LogicException => $exception);
        } catch (LogicException $thrown) {
            self::assertSame($exception, $thrown);

            return;
        }

        self::fail('No exception was thrown.');
    }

    public function testGetThrowsTheDefaultExceptionWhenEmpty(): void
    {
        $exception = new LogicException('No user');
        $optional = self::emptyString()->withDefaultException(static fn (): LogicException => $exception);

        self::assertGetThrows($exception, $optional);
    }

    public function testTheLastDefaultExceptionIsUsed(): void
    {
        $exception = new LogicException('No user');
        $optional = self::emptyString()
            ->withDefaultException(self::neverCalled(...))
            ->withDefaultException(static fn (): LogicException => $exception);

        self::assertGetThrows($exception, $optional);
    }

    public function testWithDefaultExceptionDoesNotChangeTheOriginal(): void
    {
        $optional = self::emptyString();
        $optional->withDefaultException(self::neverCalled(...));

        $this->expectException(NoSuchElementException::class);

        $optional->get();
    }

    /**
     * @param callable(Optional<string>, bool|callable): Optional<mixed> $step
     */
    #[DataProvider('provideStepsWithAnEmptyResult')]
    public function testMapAndFilterResetKeepOrReplaceTheDefaultException(string $value, callable $step): void
    {
        $own = new LogicException('Own');
        $other = new LogicException('Other');
        $optional = Optional::fromNullable($value === '' ? null : $value)
            ->withDefaultException(static fn (): LogicException => $own);

        self::assertGetThrows($own, $step($optional, true));
        self::assertGetThrows($other, $step($optional, static fn (): LogicException => $other));

        $this->expectException(NoSuchElementException::class);

        $step($optional, false)->get();
    }

    /**
     * @return iterable<string, array{string, callable(Optional<string>, bool|callable(): LogicException): Optional<mixed>}>
     */
    public static function provideStepsWithAnEmptyResult(): iterable
    {
        $map = static fn (Optional $optional, bool|callable $supplier): Optional
            => $optional->map(static fn (): ?string => null, $supplier);
        $filter = static fn (Optional $optional, bool|callable $supplier): Optional
            => $optional->filter(static fn (): bool => false, $supplier);

        yield 'map without a value' => ['', $map];
        yield 'map to null' => ['value', $map];
        yield 'filter without a value' => ['', $filter];
        yield 'filter without a match' => ['value', $filter];
    }

    public function testMapAndFilterResetTheDefaultExceptionByDefault(): void
    {
        $optional = self::emptyString()->withDefaultException(self::neverCalled(...));

        foreach ([$optional->map(strlen(...)), $optional->filter(static fn (): bool => true)] as $result) {
            try {
                $result->get();
                self::fail('No exception was thrown.');
            } catch (NoSuchElementException) {
                self::assertIsEmpty($result);
            }
        }
    }

    public function testAMatchingFilterAlsoAppliesTheExceptionArgument(): void
    {
        $own = new LogicException('Own');
        $optional = Optional::fromNullable('value')->withDefaultException(static fn (): LogicException => $own);
        $matches = static fn (): bool => true;
        $toNull = static fn (): ?string => null;

        self::assertContainsValue('value', $optional->filter($matches));
        self::assertGetThrows($own, $optional->filter($matches, true)->map($toNull, true));

        $this->expectException(NoSuchElementException::class);

        $optional->filter($matches)->map($toNull, true)->get();
    }

    public function testTheDefaultExceptionIsOnlyCreatedWhenItIsThrown(): void
    {
        $present = Optional::fromNullable('value')->withDefaultException(self::neverCalled(...));
        $empty = self::emptyString()->withDefaultException(self::neverCalled(...));

        self::assertContainsValue('value', $present);
        self::assertIsEmpty($empty);
        self::assertSame('default', $empty->orElse('default'));
        self::assertSame('supplied', $empty->orElseGet(static fn (): string => 'supplied'));
    }

    public function testOrElseThrowIgnoresTheDefaultException(): void
    {
        $this->expectExceptionObject(new LogicException('From the caller'));

        self::emptyString()
            ->withDefaultException(self::neverCalled(...))
            ->orElseThrow(static fn (): LogicException => new LogicException('From the caller'));
    }

    public function testTheDefaultExceptionDoesNotAffectEquality(): void
    {
        $empty = self::emptyString();
        $present = Optional::fromNullable('value');

        self::assertTrue($empty->withDefaultException(self::neverCalled(...))->equals($empty));
        self::assertTrue($empty->equals($empty->withDefaultException(self::neverCalled(...))));
        self::assertTrue($present->withDefaultException(self::neverCalled(...))->equals($present));
    }

    /**
     * @param Optional<mixed> $optional
     */
    #[DataProvider('provideOptionalsToSerialize')]
    public function testSerializationIsBlocked(Optional $optional): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('An optional cannot be serialized, serialize its value instead');

        serialize($optional);
    }

    /**
     * @return iterable<string, array{Optional<mixed>}>
     */
    public static function provideOptionalsToSerialize(): iterable
    {
        yield 'empty' => [Optional::empty()];
        yield 'present' => [Optional::fromNullable('value')];
        yield 'with its own exception' => [
            Optional::fromNullable('value')->withDefaultException(static fn (): LogicException => new LogicException()),
        ];
    }

    public function testUnserializationIsBlocked(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('An optional cannot be unserialized');

        // The format of version 0.1.0, which did not block serialization.
        unserialize("O:18:\"Par\\Types\\Optional\":1:{s:25:\"\0Par\\Types\\Optional\0value\";i:1;}");
    }

    /**
     * @param Optional<mixed> $optional
     */
    private static function assertGetThrows(LogicException $expected, Optional $optional): void
    {
        try {
            $optional->get();
        } catch (LogicException $thrown) {
            self::assertSame($expected, $thrown);

            return;
        }

        self::fail('No exception was thrown.');
    }

    /**
     * Unlike Optional::empty(), its type tells PHPStan that there could have been a value.
     *
     * @return Optional<string>
     */
    private static function emptyString(): Optional
    {
        return Optional::empty();
    }

    private static function neverCalled(): never
    {
        self::fail('This callback must not be called.');
    }

    /**
     * @param Optional<mixed> $optional
     */
    private static function assertIsEmpty(Optional $optional): void
    {
        self::assertTrue($optional->isEmpty());
        self::assertFalse($optional->isPresent());
    }

    /**
     * @param Optional<mixed> $optional
     */
    private static function assertContainsValue(mixed $expected, Optional $optional): void
    {
        self::assertTrue($optional->isPresent());
        self::assertFalse($optional->isEmpty());
        self::assertSame($expected, $optional->get());
    }

    /**
     * @return Generator<int, mixed>
     */
    private static function generate(mixed ...$items): Generator
    {
        foreach ($items as $item) {
            yield $item;
        }
    }

    /**
     * @param Traversable<int, string> $traversable
     *
     * @return IteratorAggregate<int, string>
     */
    private static function aggregate(Traversable $traversable): IteratorAggregate
    {
        return new class ($traversable) implements IteratorAggregate {
            /**
             * @param Traversable<int, string> $traversable
             */
            public function __construct(private readonly Traversable $traversable)
            {
            }

            public function getIterator(): Traversable
            {
                return $this->traversable;
            }
        };
    }
}

/**
 * @implements Equable<Name>
 */
final readonly class Name implements Equable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
