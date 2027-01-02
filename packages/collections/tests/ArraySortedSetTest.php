<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSortedSet;
use Par\Collections\ArraySortedSet;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\HashSet;
use Par\Collections\SortedKeys;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;

use function array_diff;
use function array_unique;
use function array_values;
use function mt_rand;
use function mt_srand;
use function sort;

#[CoversClass(ArraySortedSet::class)]
#[CoversClass(AbstractSortedSet::class)]
#[CoversClass(SortedKeys::class)]
final class ArraySortedSetTest extends TestCase
{
    public function testAddsElementsToTheirPosition(): void
    {
        $set = ArraySortedSet::of(10, 30);

        self::assertTrue($set->add(20));
        self::assertFalse($set->add(20));
        self::assertTrue($set->addAll(['x' => 40, 'y' => 5, 'z' => 40]));
        self::assertFalse($set->addAll([5, 10]));
        self::assertFalse($set->addAll($set));
        self::assertSame([5, 10, 20, 30, 40], $set->toArray());
    }

    public function testStaysSortedAfterManyChanges(): void
    {
        mt_srand(1);
        $set = ArraySortedSet::orderedBy(Comparators::integers());
        $expected = [];

        for ($step = 0; $step < 300; $step++) {
            $element = mt_rand(0, 40);
            if (mt_rand(0, 2) === 0) {
                $set->remove($element);
                $expected = array_diff($expected, [$element]);
            } else {
                $set->add($element);
                $expected[] = $element;
            }
            $expected = array_values(array_unique($expected));
            sort($expected);

            self::assertSame($expected, $set->toArray());
        }
    }

    public function testAnElementWithTheSamePositionComesAfterTheExistingOnes(): void
    {
        $set = ArraySortedSet::from(['a', 'bb'], new ByLength());
        $set->add('c');
        $set->add('b');

        self::assertSame(['a', 'c', 'b', 'bb'], $set->toArray());
        self::assertTrue($set->remove('c'));
        self::assertSame(['a', 'b', 'bb'], $set->toArray());
    }

    public function testNothingIsAddedWhenAnElementCannotBeComparedOrTheIterableFails(): void
    {
        /** @var ArraySortedSet<int|string|float> $set */
        $set = ArraySortedSet::of(1, 2);
        $failing = static function (): Generator {
            yield 3;

            throw new LogicException();
        };
        $calls = [
            static fn () => $set->add('a'),
            static fn () => $set->addAll([3, 'a']),
            static fn () => $set->addAll($failing()),
            static function (): void {
                ArraySortedSet::of()->add(NAN);
            },
        ];

        foreach ($calls as $call) {
            try {
                $call();
                self::fail('The exception was not passed on.');
            } catch (IncomparableException | LogicException) {
                self::assertSame([1, 2], $set->toArray());
            }
        }
    }

    public function testRemovesElements(): void
    {
        /** @var ArraySortedSet<int|string> $set */
        $set = ArraySortedSet::of(1, 2, 3, 4, 5, 6);

        self::assertTrue($set->remove(3));
        self::assertFalse($set->remove(3));
        self::assertFalse($set->remove('1'));
        self::assertTrue($set->removeAll([1, 'x', 9]));
        self::assertFalse($set->removeAll(['x']));
        self::assertTrue($set->removeIf(static fn (int|string $element): bool => $element === 2));
        self::assertFalse($set->removeIf(static fn (int|string $element): bool => $element === 2));
        self::assertTrue($set->retainAll(HashSet::of(6, 5, 'x')));
        self::assertFalse($set->retainAll($set));
        self::assertSame([5, 6], $set->toArray());
        self::assertTrue($set->removeAll($set));
        self::assertTrue($set->isEmpty());
    }

    public function testRemovesTheFirstAndLastElement(): void
    {
        $set = ArraySortedSet::of(2, 3, 1);

        self::assertSame(1, $set->removeFirst());
        self::assertSame(3, $set->removeLast());
        self::assertSame([2], $set->toArray());
        $set->clear();

        foreach ([$set->removeFirst(...), $set->removeLast(...)] as $method) {
            try {
                $method();
                self::fail('An empty set has no first or last element.');
            } catch (EmptyCollectionException) {
                self::assertCount(0, $set);
            }
        }
    }

    public function testClearKeepsTheComparator(): void
    {
        $set = ArraySortedSet::from([1, 2], Comparators::integers()->reversed());
        $set->clear();
        $set->addAll([1, 2]);

        self::assertSame([2, 1], $set->toArray());
    }

    public function testALoopIsNotAffectedByChanges(): void
    {
        $set = ArraySortedSet::of(1, 2);
        $seen = [];
        foreach ($set as $index => $element) {
            $seen[$index] = $element;
            $set->add($element + 10);
            $set->remove($element);
        }

        self::assertSame([1, 2], $seen);
        self::assertSame([11, 12], $set->toArray());
    }

    public function testCopiesAreIndependent(): void
    {
        $set = ArraySortedSet::of(1, 2);
        $clone = clone $set;
        $immutable = $set->toImmutable();
        $head = $set->headSet(2);
        $reversed = $set->reversed();

        $set->add(3);
        $clone->add(4);
        $head->add(0);
        $reversed->add(5);

        self::assertSame([1, 2, 3], $set->toArray());
        self::assertSame([1, 2, 4], $clone->toArray());
        self::assertSame([1, 2], $immutable->toArray());
        self::assertSame([0, 1], $head->toArray());
        self::assertSame([5, 2, 1], $reversed->toArray());
    }
}
