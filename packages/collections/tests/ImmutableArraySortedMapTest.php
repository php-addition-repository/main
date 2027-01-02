<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSortedMap;
use Par\Collections\ImmutableArraySortedMap;
use Par\Collections\ImmutableHashMap;
use Par\Collections\UnorderedHash;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\UnhashableException;

use function iterator_to_array;

#[CoversClass(ImmutableArraySortedMap::class)]
#[CoversClass(AbstractSortedMap::class)]
#[CoversClass(UnorderedHash::class)]
final class ImmutableArraySortedMapTest extends TestCase
{
    public function testReturnsAChangedCopy(): void
    {
        $map = ImmutableArraySortedMap::of(3, 'c', 1, 'a');

        self::assertSame([1 => 'a', 2 => 'b', 3 => 'c'], iterator_to_array($map->with(2, 'b')));
        self::assertSame([1 => 'A', 3 => 'c'], iterator_to_array($map->with(1, 'A')));
        self::assertSame([0 => 'z', 1 => 'A', 3 => 'c'], iterator_to_array($map->withAll([1 => 'A', 0 => 'z'])));
        self::assertSame([3 => 'c'], iterator_to_array($map->without(1)));
        self::assertSame($map, $map->without(2));
        self::assertSame([1 => 'a', 3 => 'c'], iterator_to_array($map));
    }

    public function testKeepsTheComparator(): void
    {
        $map = ImmutableArraySortedMap::orderedBy(Comparators::integers()->reversed())->withAll([1 => 'a', 2 => 'b']);

        self::assertSame([2 => 'b', 1 => 'a'], iterator_to_array($map));
        self::assertSame([3 => 'c', 2 => 'b', 1 => 'a'], iterator_to_array($map->toMutable()->toImmutable()->with(3, 'c')));
    }

    public function testToMutableIsIndependent(): void
    {
        $map = ImmutableArraySortedMap::of(1, 'a');
        $map->toMutable()->put(1, 'changed');

        self::assertSame('a', $map->get(1));
    }

    public function testEqualMapsHaveTheSameHash(): void
    {
        $map = ImmutableArraySortedMap::of(2, 'b', 1, 'a');

        self::assertSame(ImmutableHashMap::of(2, 'b', 1, 'a')->hash(), $map->hash());
        self::assertSame($map->reversed()->hash(), $map->hash());
        self::assertNotSame($map->with(1, 'b')->hash(), $map->hash());
    }

    public function testHasNoHashWhenAValueHasNone(): void
    {
        $this->expectException(UnhashableException::class);

        ImmutableArraySortedMap::of(1, new Unhashable())->hash();
    }
}
