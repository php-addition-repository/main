<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSortedMap;
use Par\Collections\ArraySortedMap;
use Par\Collections\Entry;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;

use function iterator_to_array;

#[CoversClass(ArraySortedMap::class)]
#[CoversClass(AbstractSortedMap::class)]
final class ArraySortedMapTest extends TestCase
{
    public function testPutsKeysInTheirPosition(): void
    {
        $map = ArraySortedMap::of(3, 'c');
        $map->put(1, 'a');
        $map->putAll([2 => 'b', 3 => 'C']);

        self::assertSame([1 => 'a', 2 => 'b', 3 => 'C'], iterator_to_array($map));
        self::assertTrue($map->putIfAbsent(0, 'zero'));
        self::assertFalse($map->putIfAbsent(1, 'other'));
        self::assertSame([0 => 'zero', 1 => 'a', 2 => 'b', 3 => 'C'], iterator_to_array($map));
    }

    public function testPutKeepsTheExistingKey(): void
    {
        $key = new Word('a');
        $map = ArraySortedMap::orderedBy(Comparators::strings()->using(static fn (Word $word): string => $word->hash()));
        $map->put($key, 1);
        $map->put(new Word('A'), 2);

        self::assertCount(1, $map);
        self::assertSame($key, $map->getFirstEntry()->key);
        self::assertSame(2, $map->getFirstEntry()->value);
    }

    public function testComputesAValueOnce(): void
    {
        $map = ArraySortedMap::of(5, 'five');

        self::assertSame('five', $map->computeIfAbsent(5, static fn (): string => 'other'));
        self::assertSame('1', $map->computeIfAbsent(1, static function (int $key) use ($map): string {
            $map->put(0, 'changed by the callback');

            return (string) $key;
        }));
        self::assertSame([0 => 'changed by the callback', 1 => '1', 5 => 'five'], iterator_to_array($map));
    }

    public function testNothingIsPutWhenAKeyCannotBeComparedOrTheIterableFails(): void
    {
        /** @var ArraySortedMap<int|string, string> $map */
        $map = ArraySortedMap::of(1, 'a');
        $failing = static function (): Generator {
            yield 2 => 'b';

            throw new LogicException();
        };
        $calls = [
            static fn () => $map->put('x', 'x'),
            static fn () => $map->putAll([1 => 'changed', 'x' => 'x']),
            static fn () => $map->putAll($failing()),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                self::fail('The exception was not passed on.');
            } catch (IncomparableException | LogicException) {
                self::assertSame([1 => 'a'], iterator_to_array($map));
            }
        }
    }

    public function testRemovesEntries(): void
    {
        $map = ArraySortedMap::of(1, 'a', 2, 'b', 3, 'c', 4, 'd');

        self::assertTrue($map->remove(2));
        self::assertFalse($map->remove(2));
        self::assertEquals(new Entry(1, 'a'), $map->removeFirstEntry());
        self::assertEquals(new Entry(4, 'd'), $map->removeLastEntry());
        self::assertSame([3 => 'c'], iterator_to_array($map));
        $map->clear();

        foreach ([$map->removeFirstEntry(...), $map->removeLastEntry(...)] as $method) {
            try {
                $method();
                self::fail('An empty map has no first or last entry.');
            } catch (EmptyCollectionException) {
                self::assertCount(0, $map);
            }
        }
    }

    public function testClearKeepsTheComparator(): void
    {
        $map = ArraySortedMap::from([1 => 'a'], Comparators::integers()->reversed());
        $map->clear();
        $map->putAll([1 => 'a', 2 => 'b']);

        self::assertSame([2 => 'b', 1 => 'a'], iterator_to_array($map));
    }

    public function testALoopIsNotAffectedByChanges(): void
    {
        $map = ArraySortedMap::of(1, 'a', 2, 'b');
        $seen = [];
        foreach ($map as $key => $value) {
            $seen[$key] = $value;
            $map->clear();
        }

        self::assertSame([1 => 'a', 2 => 'b'], $seen);
    }

    public function testCopiesAreIndependent(): void
    {
        $map = ArraySortedMap::of(1, 'a');
        $clone = clone $map;
        $immutable = $map->toImmutable();
        $keys = $map->keySet();

        $map->put(1, 'changed');
        $clone->put(2, 'b');
        $keys->add(3);

        self::assertSame([1 => 'changed'], iterator_to_array($map));
        self::assertSame([1 => 'a', 2 => 'b'], iterator_to_array($clone));
        self::assertSame([1 => 'a'], iterator_to_array($immutable));
        self::assertSame([1, 3], $keys->toArray());
    }
}
