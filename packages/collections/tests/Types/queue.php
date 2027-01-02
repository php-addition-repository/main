<?php

declare(strict_types=1);

namespace Par\Collections\Tests\Types;

use Par\Collections\ArrayDeque;
use Par\Collections\Deque;
use Par\Collections\PriorityQueue;
use Par\Collections\Queue;
use Par\Collections\Tests\Word;
use Par\Comparison\Comparators;

use function PHPStan\Testing\assertType;

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param Queue<string> $queue
 * @param Deque<string> $deque
 */
function queueTypes(string $string, int $integer, iterable $integers, Queue $queue, Deque $deque): void
{
    $byText = Comparators::strings()->using(static fn (Word $word): string => $word->text);

    assertType('Par\Collections\ArrayDeque<int|string>', ArrayDeque::of($string, $integer));
    assertType('Par\Collections\ArrayDeque<int>', ArrayDeque::from($integers));
    assertType('Par\Collections\PriorityQueue<string>', PriorityQueue::of($string));
    assertType('Par\Collections\PriorityQueue<int>', PriorityQueue::from($integers));
    assertType('Par\Collections\PriorityQueue<int>', PriorityQueue::from($integers, Comparators::integers()));
    assertType('Par\Collections\PriorityQueue<Par\Collections\Tests\Word>', PriorityQueue::orderedBy($byText));

    assertType('string', $queue->getFirst());
    assertType('string', $queue->removeFirst());
    assertType('string|null', $queue->peek());
    assertType('string|null', $queue->poll());
    assertType('string', $deque->getLast());
    assertType('string', $deque->removeLast());
    assertType('string|null', $deque->peekLast());
    assertType('string|null', $deque->pollLast());

    assertType('list<string>', $queue->toArray());
    foreach ($queue as $index => $element) {
        assertType('int', $index);
        assertType('string', $element);
    }

    assertType('Par\Collections\ImmutableSequence<string>', $queue->toImmutable());
    assertType('Par\Collections\ImmutableArrayList<int>', ArrayDeque::from($integers)->toImmutable());
    assertType('Par\Collections\ImmutableArrayList<int>', PriorityQueue::from($integers)->toImmutable());
}
