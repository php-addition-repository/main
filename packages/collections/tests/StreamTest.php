<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSequence;
use Par\Collections\AbstractSet;
use Par\Collections\ArrayDeque;
use Par\Collections\ArrayList;
use Par\Collections\ArraySortedSet;
use Par\Collections\Collection;
use Par\Collections\HashSet;
use Par\Collections\ImmutableArrayList;
use Par\Collections\ImmutableArraySortedSet;
use Par\Collections\ImmutableHashSet;
use Par\Collections\MutableCollection;
use Par\Collections\PriorityQueue;
use Par\Comparison\Comparators;

#[CoversClass(AbstractSequence::class)]
#[CoversClass(AbstractSet::class)]
#[CoversClass(ArrayDeque::class)]
#[CoversClass(PriorityQueue::class)]
final class StreamTest extends TestCase
{
    /**
     * @param Collection<Word> $collection
     */
    #[DataProvider('provideCollections')]
    public function testEveryCallStartsANewStreamOfTheElements(Collection $collection): void
    {
        $text = static fn (Word $word): string => $word->text;

        self::assertSame(2, $collection->stream()->count());
        self::assertSame(['a', 'b'], $collection->stream()->map($text)->toArray());
    }

    /**
     * @return iterable<string, array{Collection<Word>}>
     */
    public static function provideCollections(): iterable
    {
        $words = [new Word('a'), new Word('b')];
        $byText = Comparators::strings()->using(static fn (Word $word): string => $word->text);

        yield 'ArrayList' => [ArrayList::from($words)];
        yield 'ImmutableArrayList' => [ImmutableArrayList::from($words)];
        yield 'ArraySortedSet' => [ArraySortedSet::from($words, $byText)];
        yield 'ImmutableArraySortedSet' => [ImmutableArraySortedSet::from($words, $byText)];
        yield 'HashSet' => [HashSet::from($words)];
        yield 'ImmutableHashSet' => [ImmutableHashSet::from($words)];
        yield 'ArrayDeque' => [ArrayDeque::from($words)];
        yield 'PriorityQueue' => [PriorityQueue::from($words, $byText)];
    }

    /**
     * @param MutableCollection<int> $collection
     */
    #[DataProvider('provideMutableCollections')]
    public function testReadsTheCollectionWhenTheResultIsRequested(MutableCollection $collection): void
    {
        $seen = [];
        $stream = $collection->stream();
        $collection->add(3);

        foreach ($stream as $element) {
            $seen[] = $element;
            $collection->add($element + 10);
        }

        self::assertSame([1, 2, 3], $seen);
        self::assertCount(6, $collection);
    }

    /**
     * @return iterable<string, array{MutableCollection<int>}>
     */
    public static function provideMutableCollections(): iterable
    {
        yield 'ArrayList' => [ArrayList::of(1, 2)];
        yield 'ArraySortedSet' => [ArraySortedSet::of(2, 1)];
        yield 'HashSet' => [HashSet::of(1, 2)];
        yield 'ArrayDeque' => [ArrayDeque::of(1, 2)];
        yield 'PriorityQueue' => [PriorityQueue::of(2, 1)];
    }
}
