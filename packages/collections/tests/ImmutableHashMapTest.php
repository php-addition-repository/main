<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractMap;
use Par\Collections\HashKey;
use Par\Collections\ImmutableHashMap;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

#[CoversClass(ImmutableHashMap::class)]
#[CoversClass(AbstractMap::class)]
#[CoversClass(HashKey::class)]
final class ImmutableHashMapTest extends TestCase
{
    public function testReturnsChangedCopies(): void
    {
        $word = new Word('a');
        $map = ImmutableHashMap::of($word, 1);

        $changed = $map->with(new Word('A'), 2)->with('b', 3);
        self::assertSame([$word, 'b'], $changed->keySet()->toArray());
        self::assertSame([2, 3], $changed->values()->toArray());
        self::assertSame([1, 2, 3], $map->withAll(['b' => 2, 'c' => 3])->values()->toArray());
        self::assertTrue($map->without(new Word('A'))->isEmpty());
        self::assertSame($map, $map->without('a'));

        self::assertSame([1], $map->values()->toArray());
    }

    public function testChangesToTheMutableCopyDoNotAffectIt(): void
    {
        $map = ImmutableHashMap::from(['a' => 1]);
        $mutable = $map->toMutable();
        $mutable->put('a', 2);

        self::assertSame(1, $map->get('a'));
        self::assertSame(2, $mutable->get('a'));
    }

    public function testEqualMapsHaveTheSameHashInAnyOrder(): void
    {
        $map = ImmutableHashMap::of(new Word('a'), 1, 'b', 2);

        self::assertSame($map->hash(), Values::hash(ImmutableHashMap::of('b', 2, new Word('A'), 1)));
        self::assertNotSame($map->hash(), ImmutableHashMap::of(new Word('a'), 2, 'b', 1)->hash());
        self::assertNotSame($map->hash(), ImmutableHashMap::of(new Word('a'), 1)->hash());
    }

    public function testAMapWithAnUnhashableValueHasNoHash(): void
    {
        $this->expectException(UnhashableException::class);

        ImmutableHashMap::of('a', new Unhashable())->hash();
    }
}
