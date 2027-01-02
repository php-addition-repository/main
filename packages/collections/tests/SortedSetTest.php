<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Exception;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSet;
use Par\Collections\AbstractSortedSet;
use Par\Collections\ArrayList;
use Par\Collections\ArraySortedSet;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\HashSet;
use Par\Collections\ImmutableArraySortedSet;
use Par\Collections\ImmutableHashSet;
use Par\Collections\Set;
use Par\Collections\SortedKeys;
use Par\Collections\SortedSet;
use Par\Collections\UnorderedHash;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;

use function iterator_to_array;
use function serialize;
use function unserialize;

/**
 * What the mutable and immutable sorted set have in common.
 */
#[CoversClass(AbstractSortedSet::class)]
#[CoversClass(ArraySortedSet::class)]
#[CoversClass(ImmutableArraySortedSet::class)]
#[CoversClass(SortedKeys::class)]
#[CoversClass(UnorderedHash::class)]
#[CoversClass(AbstractSet::class)]
final class SortedSetTest extends TestCase
{
    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReadsTheElementsInOrder(string $class): void
    {
        $generator = static function (): Generator {
            yield 'same key' => 3;
            yield 'same key' => 1;
            yield 'same key' => 3;
        };

        self::assertSame([1, 2, 3], $class::of(3, 1, 2, 1)->toArray());
        self::assertSame([1, 3], $class::from($generator())->toArray());
        self::assertSame([1, 3], iterator_to_array($class::of(3, 1)));
        self::assertSame([1, 3], $class::of(3, 1)->stream()->toArray());
        self::assertSame([3, 1], $class::from([1, 3], Comparators::integers()->reversed())->toArray());
        self::assertSame([], $class::orderedBy(Comparators::integers())->toArray());
        self::assertTrue($class::of()->isEmpty());
        self::assertCount(2, $class::of(3, 1));
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testDifferentElementsCanHaveTheSamePosition(string $class): void
    {
        $set = $class::from(['bb', 'c', 'a', 'dd', 'c', 'b'], new ByLength());

        self::assertSame(['c', 'a', 'b', 'bb', 'dd'], $set->toArray());
        self::assertTrue($set->contains('a'));
        self::assertTrue($set->contains('dd'));
        self::assertFalse($set->contains('d'));
        self::assertSame([1, 1.0], $class::of(1, 1.0)->toArray());
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testEqualElementsOccurOnceAndTheFirstOneIsKept(string $class): void
    {
        $word = new Word('a');
        $set = $class::from([new Word('b'), $word, new Word('A')], self::words());

        self::assertCount(2, $set);
        self::assertSame($word, $set->getFirst());
        self::assertTrue($set->containsAll([new Word('B'), new Word('A')]));
        self::assertFalse($set->containsAll([new Word('B'), new Word('C')]));
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnElementDoesNotNeedAHash(string $class): void
    {
        $same = Comparators::with(static fn (mixed $value, mixed $otherValue): Order => Order::Equal);
        $set = $class::from([new Unhashable(), new Unhashable()], $same);

        self::assertCount(1, $set);
        self::assertTrue($set->contains(new Unhashable()));
        self::assertFalse($set->equals(HashSet::of(1)));
        self::assertFalse(HashSet::of(1)->equals($set));
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testDoesNotContainAnElementThatCannotBeCompared(string $class): void
    {
        self::assertFalse($class::of(1, 2)->contains('1'));
        self::assertFalse($class::of(1, 2)->contains(null));
        self::assertFalse($class::from([new Word('a')], self::words())->contains('a'));
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testCannotBeCreatedWithElementsThatCannotBeCompared(string $class): void
    {
        foreach ([[1, 'a'], [NAN]] as $elements) {
            try {
                $class::from($elements);
                self::fail('The elements cannot be compared.');
            } catch (IncomparableException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsTheFirstAndLastElement(string $class): void
    {
        $set = $class::of(20, 10, 30);

        self::assertSame(10, $set->getFirst());
        self::assertSame(30, $set->getLast());

        /** @var SortedSet<int> $empty */
        $empty = $class::of();
        foreach ([$empty->getFirst(...), $empty->getLast(...)] as $method) {
            try {
                $method();
                self::fail('An empty set has no first or last element.');
            } catch (EmptyCollectionException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsTheNearestElement(string $class): void
    {
        $set = $class::of(10, 20, 30);

        self::assertSame(
            [null, 10, 10, 20, 30],
            [
                $set->lower(10)->orElse(null),
                $set->lower(11)->orElse(null),
                $set->lower(20)->orElse(null),
                $set->lower(30)->orElse(null),
                $set->lower(31)->orElse(null),
            ]
        );
        self::assertSame(
            [null, 10, 10, 30],
            [
                $set->floor(9)->orElse(null),
                $set->floor(10)->orElse(null),
                $set->floor(19)->orElse(null),
                $set->floor(99)->orElse(null),
            ]
        );
        self::assertSame(
            [10, 10, 20, null],
            [
                $set->ceiling(9)->orElse(null),
                $set->ceiling(10)->orElse(null),
                $set->ceiling(11)->orElse(null),
                $set->ceiling(31)->orElse(null),
            ]
        );
        self::assertSame(
            [10, 20, null],
            [
                $set->higher(9)->orElse(null),
                $set->higher(10)->orElse(null),
                $set->higher(30)->orElse(null),
            ]
        );
        self::assertTrue($class::of()->floor(1)->isEmpty());
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testTheNearestElementCanHaveTheSamePosition(string $class): void
    {
        $set = $class::from(['a', 'b', 'cc', 'dd', 'eee'], new ByLength());

        self::assertSame('b', $set->lower('xx')->get());
        self::assertSame('dd', $set->floor('xx')->get());
        self::assertSame('cc', $set->ceiling('xx')->get());
        self::assertSame('eee', $set->higher('xx')->get());
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReturnsARange(string $class): void
    {
        $set = $class::of(10, 20, 30, 40);

        self::assertInstanceOf($class, $set->headSet(30));
        self::assertSame([10, 20], $set->headSet(30)->toArray());
        self::assertSame([], $set->headSet(10)->toArray());
        self::assertSame([30, 40], $set->tailSet(30)->toArray());
        self::assertSame([], $set->tailSet(41)->toArray());
        self::assertSame([20, 30], $set->subSet(15, 40)->toArray());
        self::assertSame([], $set->subSet(20, 20)->toArray());
        self::assertSame([], $set->subSet(40, 10)->toArray());
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testReversesTheOrder(string $class): void
    {
        $set = $class::from(['a', 'b', 'cc'], new ByLength());
        $reversed = $set->reversed();

        self::assertInstanceOf($class, $reversed);
        self::assertSame(['cc', 'b', 'a'], $reversed->toArray());
        self::assertTrue($reversed->contains('a'));
        self::assertSame('cc', $reversed->floor('xx')->get());
        self::assertSame(['a', 'b', 'cc'], $reversed->reversed()->toArray());
        self::assertSame(['a', 'b', 'cc'], $set->toArray());
        self::assertTrue($set->equals($reversed));
    }

    /**
     * @param class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testCanBeSerializedWithoutAClosure(string $class): void
    {
        foreach ([[$class::of(2, 1), [1, 2]], [$class::from(['bb', 'c', 'a'], new ByLength()), ['c', 'a', 'bb']]] as $pair) {
            [$set, $elements] = $pair;
            $serialized = serialize($set);
            $restored = unserialize($serialized);

            self::assertInstanceOf($class, $restored);
            self::assertSame($elements, $restored->toArray());
            self::assertEquals($set->reversed()->toArray(), $restored->reversed()->toArray());
            self::assertTrue($restored->equals($set));
            self::assertStringNotContainsString('Ds\\', $serialized);
            self::assertStringNotContainsString('SortedKeys', $serialized);
        }

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Serialization of 'Closure' is not allowed");

        serialize($class::orderedBy(Comparators::integers()));
    }

    /**
     * @param Set<mixed> $set
     */
    #[DataProvider('provideSetPairs')]
    public function testEqualsIgnoresTheOrderAndTheClass(Set $set, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $set->equals($other));
        if ($other !== null) {
            self::assertSame($expected, $other->equals($set));
        }
    }

    /**
     * @return iterable<string, array{Set<mixed>, Equable|null, bool}>
     */
    public static function provideSetPairs(): iterable
    {
        $descending = Comparators::integers()->reversed();

        yield 'mutable and immutable' => [ArraySortedSet::of(1, 2), ImmutableArraySortedSet::of(2, 1), true];
        yield 'another comparator' => [ArraySortedSet::of(1, 2), ArraySortedSet::from([1, 2], $descending), true];
        yield 'a hash set' => [ArraySortedSet::of(1, 2), HashSet::of(2, 1), true];
        yield 'an immutable hash set' => [ImmutableArraySortedSet::of(1, 2), ImmutableHashSet::of(2, 1), true];
        yield 'another number of elements' => [ArraySortedSet::of(1), HashSet::of(1, 2), false];
        yield 'another element' => [ArraySortedSet::of(1, 2), HashSet::of(1, 3), false];
        yield 'another type' => [ArraySortedSet::of(1), HashSet::of('1'), false];
        yield 'a list' => [ArraySortedSet::of(1), ArrayList::of(1), false];
        yield 'null' => [ArraySortedSet::of(), null, false];
    }

    /**
     * @return iterable<string, array{class-string<ArraySortedSet<mixed>|ImmutableArraySortedSet<mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'mutable' => [ArraySortedSet::class];
        yield 'immutable' => [ImmutableArraySortedSet::class];
    }

    /**
     * @return Comparator<Word>
     */
    private static function words(): Comparator
    {
        return Comparators::strings()->using(static fn (Word $word): string => $word->hash());
    }
}
