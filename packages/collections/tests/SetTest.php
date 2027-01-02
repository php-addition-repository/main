<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use ArrayIterator;
use DateTimeImmutable;
use Ds\Key;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractSet;
use Par\Collections\ArrayList;
use Par\Collections\HashKey;
use Par\Collections\HashSet;
use Par\Collections\ImmutableHashSet;
use Par\Collections\Set;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;
use stdClass;

/**
 * What the mutable and immutable set have in common.
 */
#[CoversClass(AbstractSet::class)]
#[CoversClass(HashKey::class)]
#[CoversClass(HashSet::class)]
#[CoversClass(ImmutableHashSet::class)]
final class SetTest extends TestCase
{
    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIsCreatedFromSeparateElementsOrAnIterable(string $class): void
    {
        $generator = static function (): Generator {
            yield 'same key' => 'b';
            yield 'same key' => 'a';
        };

        self::assertSame(['b', 'a'], $class::of('b', 'a', 'b')->toArray());
        self::assertSame(['b', 'a'], $class::of(...['x' => 'b', 'y' => 'a'])->toArray());
        self::assertSame([], $class::of()->toArray());
        self::assertSame(['b', 'a'], $class::from(['x' => 'b', 'y' => 'a'])->toArray());
        self::assertSame(['b', 'a'], $class::from(new ArrayIterator(['b', 'a', 'a']))->toArray());
        self::assertSame(['b', 'a'], $class::from($generator())->toArray());
        self::assertSame(['b', 'a'], $class::from(ArrayList::of('b', 'a', 'b'))->toArray());
        self::assertSame(['b', 'a'], $class::from(HashSet::of('b', 'a'))->toArray());
        self::assertSame(['b', 'a'], $class::from(ImmutableHashSet::of('b', 'a'))->toArray());
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testElementsAreReadInTheOrderInWhichTheyWereAdded(string $class): void
    {
        $elements = ['z', 10, new Word('a'), null, 1.5, [1]];
        $set = $class::from($elements);

        self::assertCount(6, $set);
        self::assertFalse($set->isEmpty());
        self::assertTrue($class::of()->isEmpty());
        self::assertSame($elements, $set->toArray());
        self::assertSame($elements, iterator_to_array($set));
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testEqualElementsOccurOnceAndTheFirstOneIsKept(string $class): void
    {
        $date = '2027-01-01 12:00:00 UTC';
        $word = new Word('a');
        $moment = new DateTimeImmutable($date);
        $set = $class::of($word, $moment, new Word('A'), new DateTimeImmutable($date), new Word('b'));

        self::assertCount(3, $set);
        self::assertSame($word, $set->toArray()[0]);
        self::assertSame($moment, $set->toArray()[1]);
        self::assertTrue($set->contains(new Word('B')));
        self::assertTrue($set->contains(new DateTimeImmutable($date)));
        self::assertTrue($set->containsAll([new Word('A'), new Word('B')]));
        self::assertTrue($set->containsAll([]));
        self::assertFalse($set->containsAll([new Word('A'), new Word('C')]));
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testContainsAgreesWithValuesEquals(string $class): void
    {
        $values = [
            0, 0.0, -0.0, '0', '', false, null, 'null', 'false', NAN, INF, [], [0], ['0'], 'a', 1, 1.0, '1', true,
            [1 => 'a'], new stdClass(), new stdClass(), new Word('a'), new Word('A'), Suit::Hearts, Suit::Spades,
            self::usesItsOwnKey(), self::usesItsOwnKey(), static fn (): int => 1, STDIN,
        ];

        foreach ($values as $value) {
            foreach ($values as $candidate) {
                $expected = Values::equals($candidate, $value);

                self::assertSame($expected, $class::of($candidate)->contains($value));
                self::assertCount($expected ? 1 : 2, $class::of($candidate, $value));
            }
        }
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testDifferentElementsCanHaveTheSameHash(string $class): void
    {
        // The hash of a word is its text, so it is the same as the hash of the string.
        $set = $class::of('a', new Word('a'));

        self::assertCount(2, $set);
        self::assertTrue($set->contains('a'));
        self::assertFalse($class::of('a')->contains(new Word('a')));
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnUnhashableElementIsRejected(string $class): void
    {
        $element = new Unhashable();

        self::assertUnhashable(static fn () => $class::of($element));
        self::assertUnhashable(static fn () => $class::from([$element]));
        self::assertUnhashable(static fn () => $class::of()->contains($element));
        self::assertUnhashable(static fn () => $class::of([])->containsAll([$element]));
    }

    /**
     * @param Set<mixed> $set
     */
    #[DataProvider('provideSetPairs')]
    public function testEqualsIgnoresTheOrder(Set $set, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $set->equals($other));
        self::assertSame($expected, Values::equals($other, $set));
    }

    /**
     * @return iterable<string, array{Set<mixed>, Equable|null, bool}>
     */
    public static function provideSetPairs(): iterable
    {
        yield 'equal elements' => [HashSet::of(1, new Word('a')), HashSet::of(1, new Word('A')), true];
        yield 'another order' => [HashSet::of(1, 2), HashSet::of(2, 1), true];
        yield 'mutable and immutable' => [HashSet::of(1, 2), ImmutableHashSet::of(1, 2), true];
        yield 'both empty' => [HashSet::of(), ImmutableHashSet::of(), true];
        yield 'nested sets' => [
            HashSet::of(ImmutableHashSet::of(1, 2)),
            HashSet::of(ImmutableHashSet::of(2, 1)),
            true,
        ];
        yield 'another number of elements' => [HashSet::of(1), HashSet::of(1, 2), false];
        yield 'another element' => [HashSet::of(1, 2), HashSet::of(1, 3), false];
        yield 'another type' => [HashSet::of(1), HashSet::of('1'), false];
        yield 'a sequence' => [HashSet::of(1), ArrayList::of(1), false];
        yield 'null' => [HashSet::of(), null, false];
    }

    /**
     * @param class-string<HashSet<mixed>|ImmutableHashSet<mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testElementsAreFoundAfterUnserialize(string $class): void
    {
        $object = new stdClass();
        $set = $class::of('a', $object, new Word('b'), ImmutableHashSet::of($object));
        $serialized = serialize([$set, $object]);

        // Other objects take the identities that the original ones had.
        unset($set, $object);
        $others = array_fill(0, 5, null);
        foreach ($others as $index => $other) {
            $others[$index] = new stdClass();
        }

        $restored = unserialize($serialized);
        self::assertIsArray($restored);
        [$set, $object] = $restored;

        self::assertInstanceOf($class, $set);
        self::assertCount(4, $set);
        self::assertTrue($set->containsAll(['a', $object, new Word('B'), ImmutableHashSet::of($object)]));
        self::assertFalse($set->contains($others[0]));
        self::assertStringNotContainsString('Ds\\', $serialized);
        self::assertStringNotContainsString('HashKey', $serialized);
    }

    /**
     * @return iterable<string, array{class-string<HashSet<mixed>|ImmutableHashSet<mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'mutable' => [HashSet::class];
        yield 'immutable' => [ImmutableHashSet::class];
    }

    /**
     * An object that is equal to every other one according to `Ds`, but not according to `Values`.
     */
    private static function usesItsOwnKey(): Key
    {
        return new class () implements Key {
            public function hash(): int
            {
                return 1;
            }

            public function equals(mixed $other): bool
            {
                return true;
            }
        };
    }

    private static function assertUnhashable(callable $callback): void
    {
        try {
            $callback();
            self::fail('The element was not rejected.');
        } catch (UnhashableException $exception) {
            self::assertStringContainsString(Unhashable::class, $exception->getMessage());
        }
    }
}
