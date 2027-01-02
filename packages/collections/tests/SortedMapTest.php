<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use ArgumentCountError;
use Exception;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractMap;
use Par\Collections\AbstractSortedMap;
use Par\Collections\ArrayList;
use Par\Collections\ArraySortedMap;
use Par\Collections\Entry;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\KeyNotFoundException;
use Par\Collections\HashMap;
use Par\Collections\ImmutableArraySortedMap;
use Par\Collections\ImmutableHashMap;
use Par\Collections\Map;
use Par\Collections\Pairs;
use Par\Collections\SortedKeys;
use Par\Collections\SortedMap;
use Par\Comparison\Comparators;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use Par\Types\Optional;

use function serialize;
use function unserialize;

/**
 * What the mutable and immutable sorted map have in common.
 */
#[CoversClass(AbstractSortedMap::class)]
#[CoversClass(ArraySortedMap::class)]
#[CoversClass(ImmutableArraySortedMap::class)]
#[CoversClass(SortedKeys::class)]
#[CoversClass(Pairs::class)]
#[CoversClass(AbstractMap::class)]
final class SortedMapTest extends TestCase
{
    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReadsTheKeysInOrder(string $class): void
    {
        self::assertEntries([[1, 'a'], [2, 'b']], $class::of(2, 'b', 1, 'a'));
        self::assertEntries([[1, 'a'], [2, null]], $class::ofEntries(new Entry(2, null), new Entry(1, 'a')));
        self::assertEntries([[1, 'a'], [2, 'b']], $class::from([2 => 'b', 1 => 'a']));
        self::assertEntries(
            [[2, 'b'], [1, 'a']],
            $class::from([1 => 'a', 2 => 'b'], Comparators::integers()->reversed())
        );
        self::assertEntries([], $class::orderedBy(Comparators::integers()));
        self::assertTrue($class::from([])->isEmpty());
        self::assertCount(2, $class::of(2, 'b', 1, 'a'));
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFromKeepsTheFirstKeyAndTheLastValue(string $class): void
    {
        $key = new Word('a');
        $entries = static function () use ($key): Generator {
            yield new Word('b') => 1;
            yield $key => 2;
            yield new Word('A') => 3;
        };
        $map = $class::from($entries(), Comparators::strings()->using(static fn (Word $word): string => $word->hash()));

        self::assertCount(2, $map);
        self::assertSame($key, $map->getFirstEntry()->key);
        self::assertSame(3, $map->get(new Word('A')));
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testRejectsInvalidPairs(string $class): void
    {
        $calls = [
            [static fn () => $class::of(1, 'a', 2), ArgumentCountError::class],
            [static fn () => $class::of(1, 'a', 1, 'b'), DuplicateKeyException::class],
            [static fn () => $class::ofEntries(new Entry(1, 'a'), new Entry(1, 'b')), DuplicateKeyException::class],
            [static fn () => $class::of(1, 'a', 'b', 'b'), IncomparableException::class],
        ];

        foreach ($calls as [$call, $exception]) {
            try {
                $call();
                self::fail("$exception was not thrown.");
            } catch (ArgumentCountError | DuplicateKeyException | IncomparableException $thrown) {
                self::assertInstanceOf($exception, $thrown);
            }
        }
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsValues(string $class): void
    {
        $map = $class::of(1, 'a', 2, null);

        self::assertSame('a', $map->get(1));
        self::assertNull($map->getOrDefault(2, 'default'));
        self::assertSame('default', $map->getOrDefault('1', 'default'));
        self::assertTrue($map->containsKey(2));
        self::assertFalse($map->containsKey(1.0));
        self::assertFalse($map->containsKey('a'));
        self::assertTrue($map->containsValue(null));
        self::assertFalse($map->containsValue('b'));

        $this->expectException(KeyNotFoundException::class);
        $map->get(3);
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsTheFirstLastAndNearestEntry(string $class): void
    {
        $map = $class::of(20, 'b', 10, 'a', 30, 'c');
        $value = static fn (Optional $entry): mixed => $entry->map(static fn (Entry $found) => $found->value)->orElse(null);

        self::assertEquals(new Entry(10, 'a'), $map->getFirstEntry());
        self::assertEquals(new Entry(30, 'c'), $map->getLastEntry());
        self::assertSame([null, 'a'], [$value($map->lowerEntry(10)), $value($map->lowerEntry(20))]);
        self::assertSame([null, 'a', 'b'], [
            $value($map->floorEntry(9)),
            $value($map->floorEntry(19)),
            $value($map->floorEntry(20)),
        ]);
        self::assertSame(['b', 'c', null], [
            $value($map->ceilingEntry(20)),
            $value($map->ceilingEntry(21)),
            $value($map->ceilingEntry(31)),
        ]);
        self::assertSame(['c', null], [$value($map->higherEntry(20)), $value($map->higherEntry(30))]);
        self::assertTrue($class::of(1, null)->floorEntry(1)->isPresent());

        /** @var SortedMap<int, int> $empty */
        $empty = $class::from([]);
        foreach ([$empty->getFirstEntry(...), $empty->getLastEntry(...)] as $method) {
            try {
                $method();
                self::fail('An empty map has no first or last entry.');
            } catch (EmptyCollectionException) {
                self::assertCount(0, $empty);
            }
        }
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReturnsARangeOrTheReverse(string $class): void
    {
        $map = $class::of(3, 'c', 1, 'a', 2, 'b');

        self::assertInstanceOf($class, $map->headMap(2));
        self::assertEntries([[1, 'a']], $map->headMap(2));
        self::assertEntries([[2, 'b'], [3, 'c']], $map->tailMap(2));
        self::assertEntries([[2, 'b']], $map->subMap(2, 3));
        self::assertEntries([], $map->subMap(3, 1));
        self::assertEntries([[3, 'c'], [2, 'b'], [1, 'a']], $map->reversed());
        self::assertSame('b', $map->reversed()->get(2));
        self::assertEntries([[1, 'a'], [2, 'b'], [3, 'c']], $map);
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReturnsKeysValuesAndEntriesInOrder(string $class): void
    {
        $map = $class::from([1 => 'a', 2 => 'b'], Comparators::integers()->reversed());

        self::assertSame([2, 1], $map->keySet()->toArray());
        self::assertSame(1, $map->keySet()->floor(1)->get());
        self::assertSame(['b', 'a'], $map->values()->toArray());
        self::assertEquals([new Entry(2, 'b'), new Entry(1, 'a')], $map->entries()->toArray());
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAKeyDoesNotNeedAHash(string $class): void
    {
        $same = Comparators::with(static fn (mixed $value, mixed $otherValue): Order => Order::Equal);
        $map = $class::from(
            (static fn (): Generator => yield new Unhashable() => 1)(),
            $same
        );

        self::assertSame(1, $map->get(new Unhashable()));
        self::assertFalse($map->equals(HashMap::of(1, 1)));
        self::assertFalse(HashMap::of(1, 1)->equals($map));
    }

    /**
     * @param class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testCanBeSerializedWithoutAClosure(string $class): void
    {
        $serialized = serialize($class::from(['bb' => 1, 'a' => 2], new ByLength()));
        $restored = unserialize($serialized);

        self::assertInstanceOf($class, $restored);
        self::assertEntries([['a', 2], ['bb', 1]], $restored);
        self::assertSame('a', $restored->floorEntry('x')->get()->key);
        self::assertStringNotContainsString('Ds\\', $serialized);
        self::assertStringNotContainsString('SortedKeys', $serialized);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Serialization of 'Closure' is not allowed");

        serialize($class::orderedBy(Comparators::integers()));
    }

    /**
     * @param Map<mixed, mixed> $map
     */
    #[DataProvider('provideMapPairs')]
    public function testEqualsIgnoresTheOrderAndTheClass(Map $map, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $map->equals($other));
        if ($other !== null) {
            self::assertSame($expected, $other->equals($map));
        }
    }

    /**
     * @return iterable<string, array{Map<mixed, mixed>, Equable|null, bool}>
     */
    public static function provideMapPairs(): iterable
    {
        $map = ArraySortedMap::of(1, 'a', 2, 'b');

        yield 'mutable and immutable' => [$map, $map->toImmutable(), true];
        yield 'another comparator' => [$map, $map->reversed(), true];
        yield 'a hash map' => [$map, HashMap::of(2, 'b', 1, 'a'), true];
        yield 'an immutable hash map' => [$map, ImmutableHashMap::of(2, 'b', 1, 'a'), true];
        yield 'another value' => [$map, HashMap::of(1, 'a', 2, 'c'), false];
        yield 'another key' => [$map, HashMap::of(1, 'a', 3, 'b'), false];
        yield 'another type of key' => [$map, HashMap::of(1, 'a', '2', 'b'), false];
        yield 'another number of entries' => [$map, HashMap::of(1, 'a'), false];
        yield 'a list' => [$map, ArrayList::of('a', 'b'), false];
        yield 'null' => [$map, null, false];
    }

    /**
     * @return iterable<string, array{class-string<ArraySortedMap<mixed, mixed>|ImmutableArraySortedMap<mixed, mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'mutable' => [ArraySortedMap::class];
        yield 'immutable' => [ImmutableArraySortedMap::class];
    }

    /**
     * @param list<array{mixed, mixed}> $expected
     * @param Map<mixed, mixed> $map
     */
    private static function assertEntries(array $expected, Map $map): void
    {
        $entries = [];
        foreach ($map as $key => $value) {
            $entries[] = [$key, $value];
        }

        self::assertSame($expected, $entries);
    }
}
