<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSet;
use Par\Collections\HashKey;
use Par\Collections\HashSet;
use Par\Comparison\Exception\UnhashableException;

#[CoversClass(HashSet::class)]
#[CoversClass(AbstractSet::class)]
#[CoversClass(HashKey::class)]
final class HashSetTest extends TestCase
{
    public function testAddKeepsTheExistingElement(): void
    {
        $word = new Word('a');
        /** @var HashSet<Word|string> $set */
        $set = HashSet::of($word, 'b');

        self::assertFalse($set->add(new Word('A')));
        self::assertTrue($set->add('c'));
        self::assertSame([$word, 'b', 'c'], $set->toArray());
    }

    public function testAddAllTellsWhetherTheSetChanged(): void
    {
        $word = new Word('a');
        /** @var HashSet<Word|string> $set */
        $set = HashSet::of($word);

        self::assertFalse($set->addAll([]));
        self::assertFalse($set->addAll([new Word('A')]));
        self::assertFalse($set->addAll($set));
        self::assertTrue($set->addAll(['x' => new Word('A'), 'y' => 'b', 'z' => 'b']));
        self::assertSame([$word, 'b'], $set->toArray());
    }

    public function testAddAllAddsNothingWhenTheIterableFails(): void
    {
        $set = HashSet::of('a');
        $failing = static function (): Generator {
            yield 'b';

            throw new LogicException();
        };

        try {
            $set->addAll($failing());
            self::fail('The exception was not passed on.');
        } catch (LogicException) {
            self::assertSame(['a'], $set->toArray());
        }
    }

    public function testRemovesEqualElements(): void
    {
        $set = HashSet::of(new Word('a'), new Word('b'), 1, 2);

        self::assertTrue($set->remove(new Word('A')));
        self::assertFalse($set->remove(new Word('A')));
        self::assertFalse($set->remove('1'));
        self::assertTrue($set->removeAll([new Word('B'), 2, 3]));
        self::assertSame([1], $set->toArray());
        self::assertFalse($set->removeAll([2]));
        self::assertTrue($set->removeAll($set));
        self::assertTrue($set->isEmpty());
    }

    public function testRemovesByPredicateAndRetains(): void
    {
        $words = [new Word('a'), new Word('b'), new Word('c'), new Word('d')];
        $set = HashSet::from($words);

        self::assertTrue($set->removeIf(static fn (Word $word): bool => $word->text === 'd'));
        self::assertFalse($set->removeIf(static fn (Word $word): bool => $word->text === 'd'));
        self::assertTrue($set->retainAll([new Word('C'), new Word('A'), new Word('X')]));
        self::assertSame([$words[0], $words[2]], $set->toArray());
        self::assertFalse($set->retainAll($set));

        $set->clear();
        self::assertCount(0, $set);
    }

    public function testAnElementThatIsAddedAgainGoesToTheEnd(): void
    {
        $set = HashSet::of('a', 'b');
        $set->remove('a');
        $set->add('a');

        self::assertSame(['b', 'a'], $set->toArray());
    }

    public function testRemovingAnUnhashableElementIsRejected(): void
    {
        $this->expectException(UnhashableException::class);

        HashSet::of()->remove(new Unhashable());
    }

    public function testAMutableSetCannotBeAnElement(): void
    {
        $this->expectException(UnhashableException::class);

        HashSet::of(HashSet::of());
    }

    public function testALoopIsNotAffectedByChanges(): void
    {
        $set = HashSet::of('a', 'b', 'c');
        $seen = [];

        foreach ($set as $index => $element) {
            $seen[$index] = $element;
            $set->remove($element);
            $set->add("new $element");
        }

        self::assertSame(['a', 'b', 'c'], $seen);
        self::assertSame(['new a', 'new b', 'new c'], $set->toArray());
    }

    public function testCopiesAreIndependent(): void
    {
        $set = HashSet::of('a');
        $clone = clone $set;
        $copy = HashSet::from($set);
        $immutable = $set->toImmutable();

        $set->add('set');
        $clone->add('clone');

        self::assertSame(['a', 'set'], $set->toArray());
        self::assertSame(['a', 'clone'], $clone->toArray());
        self::assertSame(['a'], $copy->toArray());
        self::assertSame(['a'], $immutable->toArray());
    }
}
