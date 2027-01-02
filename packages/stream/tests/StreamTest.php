<?php

declare(strict_types=1);

namespace Par\Stream\Tests;

use ArrayIterator;
use ArrayObject;
use Closure;
use Error;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Comparison\Comparators;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Stream\Exception\StreamAlreadyUsedException;
use Par\Stream\Stream;
use RuntimeException;

#[CoversClass(Stream::class)]
#[CoversClass(StreamAlreadyUsedException::class)]
final class StreamTest extends TestCase
{
    public function testIsCreatedFromSeparateElementsOrAnIterableWithoutItsKeys(): void
    {
        $generator = static function (): Generator {
            yield 'same key' => 'a';
            yield 'same key' => 'b';
        };

        self::assertSame(['a', 'b'], Stream::of('a', 'b')->toArray());
        self::assertSame(['a', 'b'], Stream::of(...['x' => 'a', 'y' => 'b'])->toArray());
        self::assertSame(['a', 'b'], Stream::from(['x' => 'a', 'y' => 'b'])->toArray());
        self::assertSame(['a', 'b'], Stream::from(new ArrayIterator(['a', 'b']))->toArray());
        self::assertSame(['a', 'b'], Stream::from($generator())->toArray());
        self::assertSame(['a', 'b'], Stream::from(Stream::of('a', 'b'))->toArray());
        self::assertSame([], Stream::empty()->toArray());
        self::assertSame(['a', 'b'], iterator_to_array(Stream::from($generator())));
    }

    public function testStreamsWithoutAnEndOnlyCreateTheElementsThatAreNeeded(): void
    {
        $calls = 0;
        $double = static function (int $number) use (&$calls): int {
            $calls++;

            return $number * 2;
        };

        self::assertSame([1, 2, 4, 8], Stream::iterate(1, $double)->limit(4)->toArray());
        self::assertSame(3, $calls);

        $supplier = static function () use (&$calls): int {
            return ++$calls;
        };
        self::assertSame([4, 5], Stream::generate($supplier)->limit(2)->toArray());
        self::assertSame(5, $calls);
    }

    public function testConcatJoinsStreamsInOrder(): void
    {
        self::assertSame([1, 2, 3], Stream::concat(Stream::of(1, 2), Stream::empty(), Stream::of(3))->toArray());

        /** @var list<Stream<int>> $none */
        $none = [];
        self::assertSame([], Stream::concat(...$none)->toArray());
    }

    /**
     * @param list<mixed> $expected
     * @param Stream<mixed> $stream
     */
    #[DataProvider('provideSteps')]
    public function testStepsChangeTheElements(array $expected, Stream $stream): void
    {
        // Also checks that the keys start at 0 without gaps.
        self::assertSame($expected, iterator_to_array($stream));
    }

    /**
     * @return iterable<string, array{list<mixed>, Stream<mixed>}>
     */
    public static function provideSteps(): iterable
    {
        $isSmall = static fn (int $number): bool => $number < 3;

        yield 'filter' => [[1, 2, 1], Stream::of(1, 3, 2, 1)->filter($isSmall)];
        yield 'map' => [[2, 4], Stream::of(1, 2)->map(static fn (int $number): int => $number * 2)];
        yield 'map with a built-in function' => [['A'], Stream::of('a')->map('strtoupper')];
        yield 'flatMap with arrays' => [
            [1, 1, 2, 2],
            Stream::of(1, 2)->flatMap(static fn (int $number): array => ['x' => $number, 'y' => $number]),
        ];
        yield 'flatMap with streams' => [
            [0, 0, 1],
            Stream::of(0, 1, 2)->flatMap(
                static fn (int $number): Stream => Stream::iterate(0, static fn (int $n): int => $n + 1)->limit($number)
            ),
        ];
        yield 'limit' => [[1, 2], Stream::of(1, 2, 3)->limit(2)];
        yield 'limit to nothing' => [[], Stream::of(1, 2, 3)->limit(0)];
        yield 'limit above the number of elements' => [[1], Stream::of(1)->limit(5)];
        yield 'skip' => [[3], Stream::of(1, 2, 3)->skip(2)];
        yield 'skip nothing' => [[1, 2], Stream::of(1, 2)->skip(0)];
        yield 'skip everything' => [[], Stream::of(1, 2)->skip(5)];
        yield 'takeWhile' => [[1, 2], Stream::of(1, 2, 3, 1)->takeWhile($isSmall)];
        yield 'dropWhile' => [[3, 1], Stream::of(1, 2, 3, 1)->dropWhile($isSmall)];
        yield 'sorted' => [[1, 2, 3], Stream::of(3, 1, 2)->sorted(Comparators::integers())];
        yield 'sorted keeps the order of the same position' => [
            ['a', 'c', 'bb', 'dd'],
            Stream::of('bb', 'a', 'dd', 'c')->sorted(Comparators::integers()->using(strlen(...))),
        ];
        yield 'distinct' => [[1, '1', null, 1.0], Stream::of(1, '1', null, 1, 1.0, null, '1')->distinct()];
    }

    public function testDistinctComparesByValue(): void
    {
        $names = Stream::of(new Tag('php'), new Tag('web'), new Tag('PHP'))
            ->distinct()
            ->map(static fn (Tag $tag): string => $tag->name);

        self::assertSame(['php', 'web'], $names->toArray());
    }

    public function testDistinctRefusesAnEquableWithoutAHash(): void
    {
        $equable = new class () implements Equable {
            public function equals(?Equable $other): bool
            {
                return $other === $this;
            }
        };

        $this->expectException(UnhashableException::class);

        Stream::of($equable)->distinct()->toArray();
    }

    public function testPeekSeesTheElementsOneAtATime(): void
    {
        $log = [];
        $result = Stream::of(1, 2, 3)
            ->peek(static function (int $number) use (&$log): void {
                $log[] = "in $number";
            })
            ->filter(static fn (int $number): bool => $number !== 2)
            ->peek(static function (int $number) use (&$log): void {
                $log[] = "out $number";
            });

        self::assertSame([], $log);
        self::assertSame([1, 3], $result->toArray());
        self::assertSame(['in 1', 'out 1', 'in 2', 'in 3', 'out 3'], $log);
    }

    public function testNegativeNumbersAreRefusedAndLeaveTheStreamUnused(): void
    {
        $stream = Stream::of(1, 2);

        foreach (['limit', 'skip'] as $method) {
            try {
                $stream->{$method}(-1);
                self::fail("$method() accepted a negative number");
            } catch (InvalidArgumentException $exception) {
                self::assertSame(
                    'The number of elements must not be negative, -1 given',
                    $exception->getMessage()
                );
            }
        }

        self::assertSame([1, 2], $stream->toArray());
    }

    public function testResults(): void
    {
        $isEven = static fn (int $number): bool => $number % 2 === 0;
        $add = static fn (int $sum, int $number): int => $sum + $number;

        self::assertSame(6, Stream::of(1, 2, 3)->reduce(0, $add));
        self::assertSame(5, Stream::empty()->reduce(5, $add));
        self::assertSame(3, Stream::of(1, null, 3)->count());
        self::assertSame(0, Stream::empty()->count());

        self::assertTrue(Stream::of(1, 2)->anyMatch($isEven));
        self::assertFalse(Stream::of(1, 3)->anyMatch($isEven));
        self::assertFalse(Stream::empty()->anyMatch($isEven));
        self::assertTrue(Stream::of(2, 4)->allMatch($isEven));
        self::assertFalse(Stream::of(2, 3)->allMatch($isEven));
        self::assertTrue(Stream::empty()->allMatch($isEven));
        self::assertTrue(Stream::of(1, 3)->noneMatch($isEven));
        self::assertFalse(Stream::of(1, 2)->noneMatch($isEven));
        self::assertTrue(Stream::empty()->noneMatch($isEven));
    }

    public function testFindFirst(): void
    {
        self::assertSame(1, Stream::of(1, 2)->findFirst()->get());
        self::assertTrue(Stream::empty()->findFirst()->isEmpty());
        self::assertTrue(Stream::of(null, 2)->findFirst()->isEmpty());
    }

    public function testMinAndMaxReturnTheFirstOfElementsWithTheSamePosition(): void
    {
        $byLength = Comparators::integers()->using(strlen(...));

        self::assertSame('a', Stream::of('bb', 'a', 'dd', 'c')->min($byLength)->get());
        self::assertSame('bb', Stream::of('a', 'bb', 'c', 'dd')->max($byLength)->get());
        self::assertTrue(Stream::empty()->min($byLength)->isEmpty());
        self::assertTrue(Stream::empty()->max($byLength)->isEmpty());
    }

    public function testMinAndMaxAreEmptyWhenTheyFindNull(): void
    {
        $nullsFirst = Comparators::nullsFirst(Comparators::integers());

        self::assertTrue(Stream::of(1, null, 2)->min($nullsFirst)->isEmpty());
        self::assertTrue(Stream::of(null, 1)->min($nullsFirst)->isEmpty());
        self::assertSame(2, Stream::of(null, 2, 1)->max($nullsFirst)->get());
        self::assertTrue(Stream::of(2, null, 1)->max(Comparators::nullsLast(Comparators::integers()))->isEmpty());
    }

    /**
     * @param Closure(Stream<int>): mixed $use
     */
    #[DataProvider('provideUses')]
    public function testEveryStepAndResultUsesUpTheStream(Closure $use): void
    {
        $stream = Stream::from([1, 2]);
        $use($stream);

        $this->expectException(StreamAlreadyUsedException::class);
        $this->expectExceptionMessage('The stream is already used.');

        $use($stream);
    }

    /**
     * @return iterable<string, array{Closure(Stream<int>): mixed}>
     */
    public static function provideUses(): iterable
    {
        $predicate = static fn (int $number): bool => true;
        $comparator = Comparators::integers();

        yield 'from' => [static fn (Stream $stream): mixed => Stream::from($stream)];
        yield 'concat' => [static fn (Stream $stream): mixed => Stream::concat($stream)];
        yield 'filter' => [static fn (Stream $stream): mixed => $stream->filter($predicate)];
        yield 'map' => [static fn (Stream $stream): mixed => $stream->map($predicate)];
        yield 'flatMap' => [static fn (Stream $stream): mixed => $stream->flatMap(static fn (): array => [])];
        yield 'peek' => [static fn (Stream $stream): mixed => $stream->peek($predicate)];
        yield 'limit' => [static fn (Stream $stream): mixed => $stream->limit(1)];
        yield 'skip' => [static fn (Stream $stream): mixed => $stream->skip(1)];
        yield 'takeWhile' => [static fn (Stream $stream): mixed => $stream->takeWhile($predicate)];
        yield 'dropWhile' => [static fn (Stream $stream): mixed => $stream->dropWhile($predicate)];
        yield 'distinct' => [static fn (Stream $stream): mixed => $stream->distinct()];
        yield 'sorted' => [static fn (Stream $stream): mixed => $stream->sorted($comparator)];
        yield 'foreach' => [static function (Stream $stream): void {
            foreach ($stream as $ignored) {
                break;
            }
        }];
        yield 'toArray' => [static fn (Stream $stream): mixed => $stream->toArray()];
        yield 'reduce' => [static fn (Stream $stream): mixed => $stream->reduce(0, static fn (): int => 0)];
        yield 'count' => [static fn (Stream $stream): mixed => $stream->count()];
        yield 'findFirst' => [static fn (Stream $stream): mixed => $stream->findFirst()];
        yield 'min' => [static fn (Stream $stream): mixed => $stream->min($comparator)];
        yield 'max' => [static fn (Stream $stream): mixed => $stream->max($comparator)];
        yield 'anyMatch' => [static fn (Stream $stream): mixed => $stream->anyMatch($predicate)];
        yield 'allMatch' => [static fn (Stream $stream): mixed => $stream->allMatch($predicate)];
        yield 'noneMatch' => [static fn (Stream $stream): mixed => $stream->noneMatch($predicate)];
    }

    public function testCannotBeCloned(): void
    {
        $stream = Stream::of(1);

        $this->expectException(Error::class);

        $copy = clone $stream;
    }

    public function testReadsACollectionWhenTheResultIsRequested(): void
    {
        $collection = new ArrayObject([1]);
        $array = [1];
        $fromCollection = Stream::from($collection)->map(static fn (int $number): int => $number * 10);
        $fromArray = Stream::from($array);

        $collection->append(2);
        $array[] = 2;

        self::assertSame([10, 20], $fromCollection->toArray());
        self::assertSame([1], $fromArray->toArray());
    }

    /**
     * @param Closure(Stream<int>): mixed $result
     */
    #[DataProvider('provideShortResults')]
    public function testStopsReadingAndClosesTheSourceWhenTheResultIsKnown(int $expected, Closure $result): void
    {
        $read = 0;
        $closed = false;
        $source = static function () use (&$read, &$closed): Generator {
            try {
                while (true) {
                    yield ++$read;
                }
            } finally {
                $closed = true;
            }
        };
        $stream = Stream::from($source())->map(static fn (int $number): int => $number);
        self::assertSame(0, $read);

        $result($stream);

        self::assertSame($expected, $read);
        self::assertTrue($closed);
    }

    /**
     * @return iterable<string, array{int, Closure(Stream<int>): mixed}>
     */
    public static function provideShortResults(): iterable
    {
        yield 'findFirst' => [1, static fn (Stream $stream): mixed => $stream->findFirst()];
        yield 'limit' => [2, static fn (Stream $stream): mixed => $stream->limit(2)->toArray()];
        yield 'takeWhile' => [
            3,
            static fn (Stream $stream): mixed => $stream->takeWhile(static fn (int $n): bool => $n < 3)->toArray(),
        ];
        yield 'anyMatch' => [3, static fn (Stream $stream): mixed => $stream->anyMatch(static fn (int $n): bool => $n === 3)];
        yield 'allMatch' => [3, static fn (Stream $stream): mixed => $stream->allMatch(static fn (int $n): bool => $n < 3)];
        yield 'noneMatch' => [3, static fn (Stream $stream): mixed => $stream->noneMatch(static fn (int $n): bool => $n === 3)];
        yield 'break' => [2, static function (Stream $stream): void {
            foreach ($stream as $number) {
                if ($number === 2) {
                    break;
                }
            }
        }];
    }

    public function testAnExceptionInAStepReachesTheCallerWhenTheResultIsRequested(): void
    {
        $stream = Stream::of(1)->map(static fn (int $number): int => throw new RuntimeException('From the mapper'));

        $this->expectExceptionObject(new RuntimeException('From the mapper'));

        $stream->toArray();
    }
}
