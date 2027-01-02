<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use ArrayIterator;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSequence;
use Par\Collections\ArrayList;
use Par\Collections\Exception\EmptyCollectionException;
use Par\Collections\Exception\IndexOutOfBoundsException;
use Par\Collections\ImmutableArrayList;
use Par\Collections\Sequence;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use stdClass;

/**
 * What the mutable and immutable sequence have in common.
 */
#[CoversClass(AbstractSequence::class)]
#[CoversClass(ArrayList::class)]
#[CoversClass(ImmutableArrayList::class)]
#[CoversClass(EmptyCollectionException::class)]
#[CoversClass(IndexOutOfBoundsException::class)]
final class SequenceTest extends TestCase
{
    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIsCreatedFromSeparateElementsOrAnIterable(string $class): void
    {
        $generator = static function (): Generator {
            yield 'same key' => 'a';
            yield 'same key' => 'b';
        };

        self::assertSame(['a', 'b'], $class::of('a', 'b')->toArray());
        self::assertSame(['a', 'b'], $class::of(...['x' => 'a', 'y' => 'b'])->toArray());
        self::assertSame([], $class::of()->toArray());
        self::assertSame(['a', 'b'], $class::from(['x' => 'a', 'y' => 'b'])->toArray());
        self::assertSame(['a', 'b'], $class::from(new ArrayIterator(['a', 'b']))->toArray());
        self::assertSame(['a', 'b'], $class::from($generator())->toArray());
        self::assertSame(['a', 'b'], $class::from(ArrayList::of('a', 'b'))->toArray());
        self::assertSame(['a', 'b'], $class::from(ImmutableArrayList::of('a', 'b'))->toArray());
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testElementsAreRead(string $class): void
    {
        $sequence = $class::of('a', null, 'c');

        self::assertCount(3, $sequence);
        self::assertFalse($sequence->isEmpty());
        self::assertTrue($class::of()->isEmpty());
        self::assertSame('a', $sequence->get(0));
        self::assertNull($sequence->get(1));
        self::assertSame('a', $sequence->getFirst());
        self::assertSame('c', $sequence->getLast());
        self::assertSame(['a', null, 'c'], iterator_to_array($sequence));
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testElementsAreFoundByValue(string $class): void
    {
        $date = '2027-01-01 12:00:00 UTC';
        $object = new stdClass();
        $sequence = $class::of(1, '1', new Word('a'), new DateTimeImmutable($date), $object, null, new Word('A'), 1);

        self::assertSame(0, $sequence->indexOf(1));
        self::assertSame(7, $sequence->lastIndexOf(1));
        self::assertSame(1, $sequence->indexOf('1'));
        self::assertSame(2, $sequence->indexOf(new Word('A')));
        self::assertSame(6, $sequence->lastIndexOf(new Word('a')));
        self::assertSame(3, $sequence->indexOf(new DateTimeImmutable($date)));
        self::assertSame(4, $sequence->indexOf($object));
        self::assertSame(5, $sequence->indexOf(null));

        foreach ([1.0, true, 'a', new stdClass(), new Word('b')] as $missing) {
            self::assertNull($sequence->indexOf($missing));
            self::assertNull($sequence->lastIndexOf($missing));
            self::assertFalse($sequence->contains($missing));
        }

        self::assertTrue($sequence->contains(null));
        self::assertTrue($sequence->containsAll([new Word('a'), 1]));
        self::assertTrue($sequence->containsAll([]));
        self::assertFalse($sequence->containsAll([1, 2]));
    }

    /**
     * Values that are not objects take a shorter way to the same answer.
     *
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIndexOfAgreesWithValuesEquals(string $class): void
    {
        $values = [0, 0.0, -0.0, '0', '', false, null, NAN, INF, [], [0], ['0'], 'a', 1, '1', true, [1 => 'a']];

        foreach ($values as $value) {
            foreach ($values as $candidate) {
                self::assertSame(Values::equals($candidate, $value), $class::of($candidate)->contains($value));
            }
        }
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testPartsAndReversedAreSeparateSequencesOfTheSameClass(string $class): void
    {
        $sequence = $class::of('a', 'b', 'c');

        self::assertInstanceOf($class, $sequence->subList(0, 1));
        self::assertSame(['b', 'c'], $sequence->subList(1, 3)->toArray());
        self::assertSame([], $sequence->subList(3, 3)->toArray());
        self::assertInstanceOf($class, $sequence->reversed());
        self::assertSame(['c', 'b', 'a'], $sequence->reversed()->toArray());
        self::assertSame(['a', 'b', 'c'], $sequence->toArray());
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAMissingIndexIsRejected(string $class): void
    {
        $sequence = $class::of('a', 'b');

        self::assertIndexOutOfBounds(static fn () => $sequence->get(2));
        self::assertIndexOutOfBounds(static fn () => $sequence->get(-1));
        self::assertIndexOutOfBounds(static fn () => $sequence->subList(-1, 1));
        self::assertIndexOutOfBounds(static fn () => $sequence->subList(0, 3));
        self::assertIndexOutOfBounds(static fn () => $sequence->subList(2, 1));
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnEmptySequenceHasNoFirstElement(string $class): void
    {
        $this->expectException(EmptyCollectionException::class);

        $class::of()->getFirst();
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnEmptySequenceHasNoLastElement(string $class): void
    {
        $this->expectException(EmptyCollectionException::class);

        $class::of()->getLast();
    }

    /**
     * @param Sequence<mixed> $sequence
     */
    #[DataProvider('provideSequencePairs')]
    public function testEqualsComparesElementsAndOrder(Sequence $sequence, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $sequence->equals($other));
        self::assertSame($expected, Values::equals($other, $sequence));
    }

    /**
     * @return iterable<string, array{Sequence<mixed>, Equable|null, bool}>
     */
    public static function provideSequencePairs(): iterable
    {
        yield 'equal elements' => [ArrayList::of(1, new Word('a')), ArrayList::of(1, new Word('A')), true];
        yield 'mutable and immutable' => [ArrayList::of(1, 2), ImmutableArrayList::of(1, 2), true];
        yield 'both empty' => [ArrayList::of(), ImmutableArrayList::of(), true];
        yield 'nested sequences' => [ArrayList::of(ArrayList::of(1)), ArrayList::of(ImmutableArrayList::of(1)), true];
        yield 'another order' => [ArrayList::of(1, 2), ArrayList::of(2, 1), false];
        yield 'another number of elements' => [ArrayList::of(1), ArrayList::of(1, 1), false];
        yield 'another type' => [ArrayList::of(1), ArrayList::of('1'), false];
        yield 'another equable' => [ArrayList::of(), new Word('a'), false];
        yield 'null' => [ArrayList::of(), null, false];
    }

    /**
     * @param class-string<ArrayList<mixed>|ImmutableArrayList<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testASerializedSequenceIsEqualAfterwards(string $class): void
    {
        $sequence = $class::of('a', new Word('b'), null);
        $serialized = serialize($sequence);
        $restored = unserialize($serialized);

        self::assertInstanceOf($class, $restored);
        self::assertTrue($sequence->equals($restored));
        self::assertStringNotContainsString('Ds\\', $serialized);
    }

    /**
     * @return iterable<string, array{class-string<ArrayList<mixed>|ImmutableArrayList<mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'mutable' => [ArrayList::class];
        yield 'immutable' => [ImmutableArrayList::class];
    }

    private static function assertIndexOutOfBounds(callable $callback): void
    {
        try {
            $callback();
            self::fail('The index or range was not rejected.');
        } catch (IndexOutOfBoundsException $exception) {
            self::assertStringContainsString('does not exist in a sequence with 2 element(s)', $exception->getMessage());
        }
    }
}
