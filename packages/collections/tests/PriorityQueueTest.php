<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\PriorityQueue;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\IncomparableException;

use function serialize;
use function unserialize;

#[CoversClass(PriorityQueue::class)]
final class PriorityQueueTest extends TestCase
{
    public function testGivesTheSmallestElementFirst(): void
    {
        $queue = PriorityQueue::of(3, 1);
        $queue->addAll([5, 2]);
        $queue->add(4);

        self::assertSame([1, 2, 3, 4, 5], $queue->toArray());
        self::assertSame([1, 2, 3, 4, 5], $queue->toImmutable()->toArray());
        self::assertSame(1, $queue->removeFirst());
        $queue->add(0);
        self::assertSame(0, $queue->removeFirst());
        self::assertSame(2, $queue->removeFirst());
    }

    public function testUsesTheComparator(): void
    {
        $queue = PriorityQueue::orderedBy(Comparators::integers()->reversed());
        $queue->addAll([1, 3, 2]);

        self::assertSame([3, 2, 1], $queue->toArray());
        self::assertSame([3, 2, 1], PriorityQueue::from([1, 3, 2], Comparators::integers()->reversed())->toArray());

        $queue->clear();
        $queue->addAll([1, 3, 2]);
        $queue->remove(2);
        self::assertSame([3, 1], (clone $queue)->toArray());
    }

    public function testEqualityLooksAtTheOrderOfRemoval(): void
    {
        $descending = PriorityQueue::from([1, 2], Comparators::integers()->reversed());

        self::assertTrue(PriorityQueue::of(2, 1)->equals(PriorityQueue::of(1, 2)));
        self::assertFalse(PriorityQueue::of(1, 2)->equals($descending));
    }

    public function testDoesNotTakeOverTheComparatorOfAnotherQueue(): void
    {
        $descending = PriorityQueue::from([1, 2], Comparators::integers()->reversed());

        self::assertSame([1, 2], PriorityQueue::from($descending)->toArray());
    }

    public function testElementsWithTheSamePositionKeepTheirOrder(): void
    {
        $queue = PriorityQueue::orderedBy(new ByLength());
        $queue->addAll(['bb', 'h', 'aa', 'g', 'f', 'e', 'd', 'c', 'b']);
        $queue->add('a');

        self::assertSame(['h', 'g', 'f', 'e', 'd', 'c', 'b', 'a', 'bb', 'aa'], $queue->toArray());

        $queue->remove('e');
        $queue->add('e');
        $clone = clone $queue;
        $clone->add('i');

        $removed = [];
        while (!$clone->isEmpty()) {
            $removed[] = $clone->removeFirst();
        }
        self::assertSame(['h', 'g', 'f', 'd', 'c', 'b', 'a', 'e', 'i', 'bb', 'aa'], $removed);
    }

    public function testAnElementThatCannotBeComparedIsNotAdded(): void
    {
        /** @var PriorityQueue<int|string> $queue */
        $queue = PriorityQueue::of(2, 1, 3);

        foreach ([static fn () => $queue->add('a'), static fn () => $queue->addAll([4, 'a'])] as $add) {
            try {
                $add();
                self::fail('A string cannot be compared with an integer.');
            } catch (IncomparableException) {
                self::assertSame([1, 2, 3], $queue->toArray());
            }
        }
    }

    public function testCannotBeCreatedWithElementsThatCannotBeCompared(): void
    {
        $this->expectException(IncomparableException::class);

        PriorityQueue::of(1, 'a');
    }

    public function testKeepsAComparatorThatCanBeSerialized(): void
    {
        $queue = PriorityQueue::from(['ccc', 'b', 'a'], new ByLength());
        $restored = unserialize(serialize($queue));

        self::assertInstanceOf(PriorityQueue::class, $restored);
        self::assertSame(['b', 'a', 'ccc'], $restored->toArray());
        $restored->add('dd');
        self::assertSame(['b', 'a', 'dd', 'ccc'], $restored->toArray());
    }

    public function testCannotBeSerializedWhenTheComparatorHasAClosure(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Serialization of 'Closure' is not allowed");

        serialize(PriorityQueue::orderedBy(Comparators::integers()));
    }
}
