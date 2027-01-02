<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSortedSet;
use Par\Collections\ImmutableArraySortedSet;
use Par\Collections\ImmutableHashSet;
use Par\Collections\UnorderedHash;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\UnhashableException;

#[CoversClass(ImmutableArraySortedSet::class)]
#[CoversClass(AbstractSortedSet::class)]
#[CoversClass(UnorderedHash::class)]
final class ImmutableArraySortedSetTest extends TestCase
{
    public function testReturnsAChangedCopy(): void
    {
        $set = ImmutableArraySortedSet::of(3, 1);

        self::assertSame([1, 2, 3], $set->with(2)->toArray());
        self::assertSame($set, $set->with(1));
        self::assertSame([0, 1, 3, 4], $set->withAll([4, 0, 1])->toArray());
        self::assertSame([3], $set->without(1)->toArray());
        self::assertSame($set, $set->without(2));
        self::assertSame([1], $set->withoutAll([2, 3])->toArray());
        self::assertSame([1, 3], $set->toArray());
    }

    public function testKeepsTheComparator(): void
    {
        $set = ImmutableArraySortedSet::orderedBy(Comparators::integers()->reversed());

        self::assertSame([3, 2, 1], $set->with(1)->withAll([3, 2])->toArray());
        self::assertSame([3, 2, 1], $set->withAll([1, 2])->toMutable()->toImmutable()->with(3)->toArray());
    }

    public function testToMutableIsIndependent(): void
    {
        $set = ImmutableArraySortedSet::of(1);
        $mutable = $set->toMutable();
        $mutable->add(0);

        self::assertSame([1], $set->toArray());
        self::assertSame([0, 1], $mutable->toArray());
    }

    public function testEqualSetsHaveTheSameHash(): void
    {
        $set = ImmutableArraySortedSet::of(2, 1);

        self::assertSame(ImmutableHashSet::of(2, 1)->hash(), $set->hash());
        self::assertSame($set->reversed()->hash(), $set->hash());
        self::assertNotSame(ImmutableArraySortedSet::of('1', '2')->hash(), $set->hash());
        self::assertTrue(ImmutableHashSet::of($set)->contains(ImmutableHashSet::of(1, 2)));
    }

    public function testHasNoHashWhenAnElementHasNone(): void
    {
        $this->expectException(UnhashableException::class);

        ImmutableArraySortedSet::from([new Unhashable()], Comparators::with(static fn (): int => 0))->hash();
    }
}
