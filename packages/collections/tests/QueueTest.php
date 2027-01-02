<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use ArrayIterator;
use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\ArrayDeque;
use Par\Collections\ArrayList;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\PriorityQueue;
use Par\Collections\Queue;
use Par\Comparison\Comparators;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function serialize;
use function unserialize;

/**
 * What all queues have in common. The elements are in ascending order, so that every queue gives them in the same order.
 */
#[CoversClass(ArrayDeque::class)]
#[CoversClass(PriorityQueue::class)]
final class QueueTest extends TestCase
{
    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIsCreatedFromSeparateElementsOrAnIterable(string $class): void
    {
        $generator = static function (): Generator {
            yield 'same key' => 1;
            yield 'same key' => 2;
        };

        self::assertSame([1, 2, 2], $class::of(1, 2, 2)->toArray());
        self::assertSame([1, 2], $class::of(...['x' => 1, 'y' => 2])->toArray());
        self::assertSame([], $class::of()->toArray());
        self::assertSame([1, 2], $class::from(['x' => 1, 'y' => 2])->toArray());
        self::assertSame([1, 2], $class::from(new ArrayIterator([1, 2]))->toArray());
        self::assertSame([1, 2], $class::from($generator())->toArray());
        self::assertSame([1, 2], $class::from(ArrayDeque::of(1, 2))->toArray());
        self::assertSame([1, 2], $class::from(PriorityQueue::of(1, 2))->toArray());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testTakesTheFirstElement(string $class): void
    {
        $queue = $class::of(1, 2, 3);

        self::assertSame(1, $queue->getFirst());
        self::assertSame(1, $queue->peek());
        self::assertCount(3, $queue);
        self::assertSame(1, $queue->removeFirst());
        self::assertSame(2, $queue->poll());
        self::assertSame([3], $queue->toArray());
        self::assertSame(3, $queue->removeFirst());
        self::assertTrue($queue->isEmpty());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnEmptyQueueGivesNullOrAnException(string $class): void
    {
        /** @var Queue<int> $queue */
        $queue = $class::of();

        self::assertNull($queue->peek());
        self::assertNull($queue->poll());
        foreach ([$queue->getFirst(...), $queue->removeFirst(...)] as $method) {
            try {
                $method();
                self::fail('An empty queue has no first element.');
            } catch (EmptyCollectionException) {
                self::assertCount(0, $queue);
            }
        }
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testNullIsAnElement(string $class): void
    {
        /** @var Queue<int|null> $queue */
        $queue = $class::of(null);

        self::assertFalse($queue->isEmpty());
        self::assertTrue($queue->contains(null));
        self::assertNull($queue->getFirst());
        self::assertNull($queue->poll());
        self::assertTrue($queue->isEmpty());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAddsElements(string $class): void
    {
        $queue = $class::of();

        self::assertTrue($queue->add(1));
        self::assertTrue($queue->addAll(['x' => 2, 'y' => 3]));
        self::assertFalse($queue->addAll([]));
        self::assertSame([1, 2, 3], $queue->toArray());
        self::assertTrue($queue->addAll($queue));
        self::assertCount(6, $queue);

        $queue->clear();
        self::assertSame([], $queue->toArray());
        self::assertTrue($queue->add(4));
        self::assertSame(4, $queue->getFirst());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAddAllAddsNothingWhenTheIterableFails(string $class): void
    {
        $queue = $class::of(1);
        $failing = static function (): Generator {
            yield 2;

            throw new LogicException();
        };

        try {
            $queue->addAll($failing());
            self::fail('The exception was not passed on.');
        } catch (LogicException) {
            self::assertSame([1], $queue->toArray());
        }
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsAndRemovesElementsByValue(string $class): void
    {
        $words = [new Word('a'), new Word('A'), new Word('b'), new Word('c'), new Word('d')];
        $queue = $this->queueOfWords($class, $words);

        self::assertTrue($queue->contains(new Word('B')));
        self::assertFalse($queue->contains(new Word('x')));
        self::assertTrue($queue->containsAll([new Word('B'), new Word('C')]));
        self::assertFalse($queue->containsAll([new Word('B'), new Word('x')]));

        self::assertTrue($queue->remove(new Word('a')));
        self::assertFalse($queue->remove(new Word('x')));
        self::assertSame([$words[1], $words[2], $words[3], $words[4]], $queue->toArray());
        self::assertTrue($queue->removeAll([new Word('B'), new Word('x')]));
        self::assertFalse($queue->removeAll([new Word('B')]));
        self::assertTrue($queue->removeIf(static fn (Word $word): bool => $word->text === 'd'));
        self::assertFalse($queue->removeIf(static fn (Word $word): bool => $word->text === 'd'));
        self::assertSame([$words[1], $words[3]], $queue->toArray());
        self::assertTrue($queue->retainAll([new Word('C')]));
        self::assertFalse($queue->retainAll($queue));
        self::assertSame([$words[3]], $queue->toArray());
        self::assertTrue($queue->removeAll($queue));
        self::assertTrue($queue->isEmpty());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testALoopDoesNotEmptyTheQueueAndIsNotAffectedByChanges(string $class): void
    {
        $queue = $class::of(1, 2, 3);
        $seen = [];

        foreach ($queue as $index => $element) {
            $seen[$index] = $element;
            $queue->removeFirst();
            $queue->add(10);
        }

        self::assertSame([1, 2, 3], $seen);
        self::assertSame([10, 10, 10], $queue->toArray());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testCopiesAreIndependent(string $class): void
    {
        $queue = $class::of(1);
        $clone = clone $queue;
        $immutable = $queue->toImmutable();

        $queue->add(2);
        $clone->add(3);

        self::assertSame([1, 2], $queue->toArray());
        self::assertSame([1, 3], $clone->toArray());
        self::assertSame([1], $immutable->toArray());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testEqualsAQueueOfTheSameKindWithEqualElementsInTheSameOrder(string $class): void
    {
        $queue = $class::of(1, 2);

        self::assertTrue($queue->equals($class::of(1, 2)));
        self::assertFalse($queue->equals($class::of(1, 3)));
        self::assertFalse($queue->equals($class::of(1)));
        self::assertSame($class === ArrayDeque::class, $queue->equals(ArrayDeque::of(1, 2)));
        self::assertSame($class === PriorityQueue::class, $queue->equals(PriorityQueue::of(1, 2)));
        self::assertFalse($queue->equals(ArrayList::of(1, 2)));
        self::assertFalse(ArrayList::of(1, 2)->equals($queue));
        self::assertFalse($queue->equals(null));
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testHasNoHash(string $class): void
    {
        $this->expectException(UnhashableException::class);

        Values::hash($class::of());
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testCanBeSerialized(string $class): void
    {
        $serialized = serialize($class::of(1, 2));
        $restored = unserialize($serialized);

        self::assertInstanceOf($class, $restored);
        self::assertSame([1, 2], $restored->toArray());
        $restored->add(3);
        self::assertSame([1, 2, 3], $restored->toArray());
        self::assertStringNotContainsString('Ds\\', $serialized);
    }

    /**
     * @return iterable<string, array{class-string<ArrayDeque<mixed>|PriorityQueue<mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'ArrayDeque' => [ArrayDeque::class];
        yield 'PriorityQueue' => [PriorityQueue::class];
    }

    /**
     * @param class-string<ArrayDeque<mixed>|PriorityQueue<mixed>> $class
     * @param list<Word> $words
     *
     * @return Queue<Word>
     */
    private function queueOfWords(string $class, array $words): Queue
    {
        return $class === ArrayDeque::class
            ? ArrayDeque::from($words)
            : PriorityQueue::from($words, Comparators::strings()->using(static fn (Word $word): string => $word->hash()));
    }
}
