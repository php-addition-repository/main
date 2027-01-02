<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\ArrayDeque;
use Par\Collections\Exception\EmptyCollectionException;

#[CoversClass(ArrayDeque::class)]
final class ArrayDequeTest extends TestCase
{
    public function testGivesTheElementsInTheOrderInWhichTheyWereAdded(): void
    {
        $queue = ArrayDeque::of('b');
        $queue->add('c');
        $queue->addLast('a');
        $queue->addFirst('d');

        self::assertSame(['d', 'b', 'c', 'a'], $queue->toArray());
        self::assertSame('d', $queue->removeFirst());
        self::assertSame('b', $queue->removeFirst());
    }

    public function testIsNotEqualWhenTheOrderDiffers(): void
    {
        self::assertFalse(ArrayDeque::of(1, 2)->equals(ArrayDeque::of(2, 1)));
    }

    public function testCanBeUsedAsAStack(): void
    {
        $stack = ArrayDeque::of('a');
        $stack->addLast('b');
        $stack->addLast('c');

        self::assertSame('c', $stack->getLast());
        self::assertSame('c', $stack->peekLast());
        self::assertSame('c', $stack->removeLast());
        self::assertSame('b', $stack->pollLast());
        self::assertSame(['a'], $stack->toArray());
    }

    public function testAnEmptyQueueHasNoLastElement(): void
    {
        /** @var ArrayDeque<int> $queue */
        $queue = ArrayDeque::of();

        self::assertNull($queue->peekLast());
        self::assertNull($queue->pollLast());
        foreach ([$queue->getLast(...), $queue->removeLast(...)] as $method) {
            try {
                $method();
                self::fail('An empty queue has no last element.');
            } catch (EmptyCollectionException) {
                self::assertCount(0, $queue);
            }
        }
    }
}
