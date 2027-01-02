<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSet;
use Par\Collections\HashKey;
use Par\Collections\ImmutableHashSet;
use Par\Comparison\Values;

#[CoversClass(ImmutableHashSet::class)]
#[CoversClass(AbstractSet::class)]
#[CoversClass(HashKey::class)]
final class ImmutableHashSetTest extends TestCase
{
    public function testReturnsChangedCopies(): void
    {
        $word = new Word('a');
        $set = ImmutableHashSet::of($word, 'b');

        self::assertSame([$word, 'b', 'c'], $set->with('c')->toArray());
        self::assertSame($set, $set->with(new Word('A')));
        self::assertSame([$word, 'b', 'c'], $set->withAll([new Word('A'), 'c', 'c'])->toArray());
        self::assertSame(['b'], $set->without(new Word('A'))->toArray());
        self::assertSame($set, $set->without('c'));
        self::assertSame(['b'], $set->withoutAll([new Word('A'), 'c'])->toArray());

        self::assertSame([$word, 'b'], $set->toArray());
    }

    public function testChangesToTheMutableCopyDoNotAffectIt(): void
    {
        $set = ImmutableHashSet::of('a');
        $mutable = $set->toMutable();
        $mutable->add('b');

        self::assertSame(['a'], $set->toArray());
        self::assertSame(['a', 'b'], $mutable->toArray());
    }

    public function testEqualSetsHaveTheSameHashInAnyOrder(): void
    {
        $set = ImmutableHashSet::of(1, '1', new Word('a'), 1.5);

        self::assertSame($set->hash(), Values::hash(ImmutableHashSet::of(1.5, new Word('A'), '1', 1)));
        self::assertNotSame($set->hash(), ImmutableHashSet::of(1, '1', new Word('a'))->hash());
        self::assertNotSame(ImmutableHashSet::of(1)->hash(), ImmutableHashSet::of('1')->hash());
    }
}
