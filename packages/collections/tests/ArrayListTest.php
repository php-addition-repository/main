<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSequence;
use Par\Collections\ArrayList;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\IndexOutOfBoundsException;
use Par\Comparison\Comparators;

#[CoversClass(ArrayList::class)]
#[CoversClass(AbstractSequence::class)]
final class ArrayListTest extends TestCase
{
    public function testAddsElements(): void
    {
        $list = ArrayList::of('b');

        self::assertTrue($list->add('b'));
        $list->addFirst('a');
        $list->addLast('d');
        $list->insert(3, 'c');
        $list->insert(5, 'e');
        $list->insert(0, '');

        self::assertSame(['', 'a', 'b', 'b', 'c', 'd', 'e'], $list->toArray());
    }

    public function testAddAllTellsWhetherTheListChanged(): void
    {
        $list = ArrayList::of('a');

        self::assertFalse($list->addAll([]));
        self::assertTrue($list->addAll(['x' => 'b']));
        self::assertTrue($list->addAll($list));
        self::assertSame(['a', 'b', 'a', 'b'], $list->toArray());
    }

    public function testAddAllAddsNothingWhenTheIterableFails(): void
    {
        $list = ArrayList::of('a');
        $failing = static function (): Generator {
            yield 'b';

            throw new LogicException();
        };

        try {
            $list->addAll($failing());
            self::fail('The exception was not passed on.');
        } catch (LogicException) {
            self::assertSame(['a'], $list->toArray());
        }
    }

    public function testRemovesTheFirstOrEveryEqualElement(): void
    {
        $words = [new Word('a'), new Word('b'), new Word('A'), 1, new Word('B')];
        $list = ArrayList::of(...$words);

        self::assertTrue($list->remove(new Word('A')));
        self::assertSame([$words[1], $words[2], 1, $words[4]], $list->toArray());
        self::assertFalse($list->remove('1'));
        self::assertTrue($list->removeAll([new Word('b'), 2]));
        self::assertSame([$words[2], 1], $list->toArray());
        self::assertFalse($list->removeAll([new Word('b'), 2]));
        self::assertTrue($list->removeAll($list));
        self::assertTrue($list->isEmpty());
    }

    public function testRemovesByPredicateAndRetains(): void
    {
        $list = ArrayList::of(1, 2, 3, 4);

        self::assertTrue($list->removeIf(static fn (int $number): bool => $number > 3));
        self::assertFalse($list->removeIf(static fn (int $number): bool => $number > 3));
        self::assertTrue($list->retainAll(self::generate(3, 1, 9)));
        self::assertSame([1, 3], $list->toArray());
        self::assertFalse($list->retainAll([3, 1]));
        self::assertTrue($list->retainAll([]));
        self::assertTrue($list->isEmpty());
    }

    public function testReplacesAndRemovesByPosition(): void
    {
        $list = ArrayList::of('a', 'b', 'c', 'd');

        $list->set(1, 'B');
        self::assertSame('c', $list->removeAt(2));
        self::assertSame('a', $list->removeFirst());
        self::assertSame('d', $list->removeLast());
        self::assertSame(['B'], $list->toArray());

        $list->clear();
        self::assertCount(0, $list);
    }

    /**
     * @param callable(ArrayList<string>): mixed $action
     */
    #[DataProvider('provideMissingIndexes')]
    public function testAMissingIndexIsRejectedAndChangesNothing(callable $action): void
    {
        $list = ArrayList::of('a', 'b');

        try {
            $action($list);
            self::fail('The index was not rejected.');
        } catch (IndexOutOfBoundsException) {
            self::assertSame(['a', 'b'], $list->toArray());
        }
    }

    /**
     * @return iterable<string, array{callable(ArrayList<string>): mixed}>
     */
    public static function provideMissingIndexes(): iterable
    {
        yield 'set after the end' => [static fn (ArrayList $list) => $list->set(2, 'c')];
        yield 'set before the start' => [static fn (ArrayList $list) => $list->set(-1, 'c')];
        yield 'insert after the end' => [static fn (ArrayList $list) => $list->insert(3, 'c')];
        yield 'insert before the start' => [static fn (ArrayList $list) => $list->insert(-1, 'c')];
        yield 'removeAt after the end' => [static fn (ArrayList $list) => $list->removeAt(2)];
        yield 'removeAt before the start' => [static fn (ArrayList $list) => $list->removeAt(-1)];
    }

    public function testRemoveFirstNeedsAnElement(): void
    {
        $this->expectException(EmptyCollectionException::class);

        ArrayList::of()->removeFirst();
    }

    public function testRemoveLastNeedsAnElement(): void
    {
        $this->expectException(EmptyCollectionException::class);

        ArrayList::of()->removeLast();
    }

    public function testSortKeepsTheOrderOfElementsWithTheSamePosition(): void
    {
        $pairs = [];
        for ($i = 0; $i < 200; $i++) {
            $pairs[] = [$i % 3, $i];
        }
        $expected = $pairs;
        usort($expected, static fn (array $a, array $b): int => $a <=> $b);

        $list = ArrayList::from($pairs);
        $list->sort(Comparators::integers()->using(static fn (array $pair): int => $pair[0]));

        self::assertSame($expected, $list->toArray());
    }

    public function testALoopIsNotAffectedByChanges(): void
    {
        $list = ArrayList::of('a', 'b', 'c');
        $seen = [];

        foreach ($list as $index => $element) {
            $seen[$index] = $element;
            $list->remove($element);
            $list->add("new $element");
        }

        self::assertSame(['a', 'b', 'c'], $seen);
        self::assertSame(['new a', 'new b', 'new c'], $list->toArray());
    }

    public function testCopiesAreIndependent(): void
    {
        $list = ArrayList::of('a', 'b');
        $clone = clone $list;
        $copy = ArrayList::from($list);
        $immutable = $list->toImmutable();
        $part = $list->subList(0, 2);

        $list->set(0, 'changed');
        $clone->add('clone');
        $part->add('part');

        self::assertSame(['changed', 'b'], $list->toArray());
        self::assertSame(['a', 'b', 'clone'], $clone->toArray());
        self::assertSame(['a', 'b'], $copy->toArray());
        self::assertSame(['a', 'b'], $immutable->toArray());
        self::assertSame(['a', 'b', 'part'], $part->toArray());
    }

    /**
     * @return Generator<int, int>
     */
    private static function generate(int ...$numbers): Generator
    {
        foreach ($numbers as $number) {
            yield $number;
        }
    }
}
