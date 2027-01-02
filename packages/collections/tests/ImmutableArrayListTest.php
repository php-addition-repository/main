<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Par\Collections\ImmutableArrayList;
use Par\Collections\Internal\SeqSequence;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImmutableArrayList::class)]
#[CoversClass(SeqSequence::class)]
final class ImmutableArrayListTest extends TestCase
{
    public function testReturnsChangedCopies(): void
    {
        $list = ImmutableArrayList::of('a', 'b', 'a');

        self::assertSame(['a', 'b', 'a', 'c'], $list->with('c')->toArray());
        self::assertSame(['a', 'b', 'a', 'c', 'd'], $list->withAll(['x' => 'c', 'y' => 'd'])->toArray());
        self::assertSame(['a', 'b', 'a', 'a', 'b', 'a'], $list->withAll($list)->toArray());
        self::assertSame(['b', 'a'], $list->without('a')->toArray());
        self::assertSame($list, $list->without('c'));
        self::assertSame(['b'], $list->withoutAll(['a', 'c'])->toArray());

        self::assertSame(['a', 'b', 'a'], $list->toArray());
    }

    public function testChangesToTheMutableCopyDoNotAffectIt(): void
    {
        $list = ImmutableArrayList::of('a');
        $mutable = $list->toMutable();
        $mutable->add('b');

        self::assertSame(['a'], $list->toArray());
        self::assertSame(['a', 'b'], $mutable->toArray());
    }

    public function testEqualListsHaveTheSameHash(): void
    {
        $list = ImmutableArrayList::of(1, new Word('a'));

        self::assertSame($list->hash(), Values::hash(ImmutableArrayList::of(1, new Word('A'))));
        self::assertNotSame($list->hash(), ImmutableArrayList::of(new Word('a'), 1)->hash());
    }

    public function testAListWithAnUnhashableElementHasNoHash(): void
    {
        $element = new class () implements Equable {
            public function equals(?Equable $other): bool
            {
                return $other instanceof self;
            }
        };

        $this->expectException(UnhashableException::class);

        ImmutableArrayList::of($element)->hash();
    }
}
