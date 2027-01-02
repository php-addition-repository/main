<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use ArgumentCountError;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractMap;
use Par\Collections\ArrayList;
use Par\Collections\Entry;
use Par\Collections\Exception\DuplicateKeyException;
use Par\Collections\Exception\KeyNotFoundException;
use Par\Collections\HashKey;
use Par\Collections\HashMap;
use Par\Collections\HashSet;
use Par\Collections\ImmutableArrayList;
use Par\Collections\ImmutableHashMap;
use Par\Collections\ImmutableHashSet;
use Par\Collections\Map;
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;
use stdClass;

/**
 * What the mutable and immutable map have in common.
 */
#[CoversClass(AbstractMap::class)]
#[CoversClass(HashMap::class)]
#[CoversClass(ImmutableHashMap::class)]
#[CoversClass(HashKey::class)]
#[CoversClass(DuplicateKeyException::class)]
#[CoversClass(KeyNotFoundException::class)]
final class MapTest extends TestCase
{
    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIsCreatedFromOneToFourPairs(string $class): void
    {
        self::assertEntries([['b', 1]], $class::of('b', 1));
        self::assertEntries([['b', 1], ['a', 2]], $class::of('b', 1, 'a', 2));
        self::assertEntries([['b', 1], ['a', 2], [3, 3]], $class::of('b', 1, 'a', 2, 3, 3));
        self::assertEntries(
            [['b', null], [null, 2], ['1', 3], [1, null]],
            $class::of('b', null, null, 2, '1', 3, 1, null)
        );
        self::assertEntries([['b', 1], ['a', 2]], $class::of(key1: 'b', value1: 1, key2: 'a', value2: 2));
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testOfRejectsAnIncompleteOrFifthPair(string $class): void
    {
        $calls = [
            static fn () => $class::of('a', 1, 'b'),
            static fn () => $class::of('a', 1, 'b', 2, 'c', 3, 'd'),
            static fn () => $class::of('a', 1, key3: 'c', value3: 3),
            static fn () => $class::of(...['a', 1, 'b', 2, 'c', 3, 'd', 4, 'e']),
            static fn () => $class::of(...['a', 1, 'b', 2, 'c', 3, 'd', 4, 'e', 5]),
        ];

        foreach ($calls as $index => $call) {
            try {
                $call();
            } catch (ArgumentCountError) {
                continue;
            }

            self::fail("Call $index was not rejected.");
        }

        $this->expectNotToPerformAssertions();
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testIsCreatedFromEntriesOrAnIterable(string $class): void
    {
        $word = new Word('a');
        $generator = static function () use ($word): Generator {
            yield $word => 1;
            yield '1' => 2;
        };

        self::assertEntries([['1', 'a'], [1, 'b']], $class::ofEntries(new Entry('1', 'a'), new Entry(1, 'b')));
        self::assertEntries([], $class::from([]));
        self::assertEntries([['x', 1], [1, 2]], $class::from(['x' => 1, '1' => 2]));
        self::assertEntries([[$word, 1], ['1', 2]], $class::from($generator()));
        self::assertEntries([[$word, 1]], $class::from(HashMap::of($word, 1)));
        self::assertEntries([[$word, 1]], $class::from(ImmutableHashMap::of($word, 1)));
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testEqualKeysOfAnIterableKeepTheFirstKeyAndTheLastValue(string $class): void
    {
        $word = new Word('a');
        $again = new Word('A');
        $generator = static function () use ($word, $again): Generator {
            yield $word => 1;
            yield 'b' => 2;
            yield $again => 3;
        };

        self::assertEntries([[$word, 3], ['b', 2]], $class::from($generator()));
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideDuplicateKeys')]
    public function testSeparateKeysMustBeDifferent(string $class, mixed $key, mixed $equal, string $message): void
    {
        $calls = [
            static fn () => $class::of($key, 1, 'other', 2, $equal, 1),
            static fn () => $class::ofEntries(new Entry($key, 1), new Entry('other', 2), new Entry($equal, 1)),
        ];

        foreach ($calls as $index => $call) {
            try {
                $call();
                self::fail("Call $index was not rejected.");
            } catch (DuplicateKeyException $exception) {
                self::assertSame($message, $exception->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>>, mixed, mixed, string}>
     */
    public static function provideDuplicateKeys(): iterable
    {
        yield 'integer' => [HashMap::class, 1, 1, 'Key 1 is given more than once'];
        yield 'string' => [ImmutableHashMap::class, 'a', 'a', 'Key "a" is given more than once'];
        yield 'equal objects' => [
            HashMap::class,
            new Word('a'),
            new Word('A'),
            'A key of type "' . Word::class . '" is given more than once',
        ];
        yield 'null' => [ImmutableHashMap::class, null, null, 'A key of type "null" is given more than once'];
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testValuesAreFoundByKey(string $class): void
    {
        $date = '2027-01-01 12:00:00 UTC';
        $object = new stdClass();
        $map = $class::ofEntries(
            new Entry(1, 'integer'),
            new Entry('1', 'string'),
            new Entry(new Word('a'), 'word'),
            new Entry(new DateTimeImmutable($date), 'date'),
            new Entry($object, 'object'),
            new Entry([1], 'array'),
            new Entry(Suit::Hearts, 'case'),
            new Entry(null, null),
        );

        self::assertCount(8, $map);
        self::assertFalse($map->isEmpty());
        self::assertTrue($class::from([])->isEmpty());
        self::assertSame('integer', $map->get(1));
        self::assertSame('string', $map->get('1'));
        self::assertSame('word', $map->get(new Word('A')));
        self::assertSame('date', $map->get(new DateTimeImmutable($date)));
        self::assertSame('object', $map->get($object));
        self::assertSame('array', $map->get([1]));
        self::assertSame('case', $map->getOrDefault(Suit::Hearts, 'default'));
        self::assertNull($map->get(null));
        self::assertNull($map->getOrDefault(null, 'default'));
        self::assertTrue($map->containsKey(null));

        foreach ([1.0, true, 'a', new stdClass(), new Word('b'), Suit::Spades] as $missing) {
            self::assertFalse($map->containsKey($missing));
            self::assertSame('default', $map->getOrDefault($missing, 'default'));
        }
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testFindsAnEqualValue(string $class): void
    {
        $map = $class::of('a', new Word('x'), 'b', null, 'c', new Unhashable());

        self::assertTrue($map->containsValue(new Word('X')));
        self::assertTrue($map->containsValue(null));
        self::assertTrue($map->containsValue(new Unhashable()));
        self::assertFalse($map->containsValue('a'));
        self::assertFalse($map->containsValue(false));
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideMissingKeys')]
    public function testAMissingKeyIsRejected(string $class, mixed $key, string $message): void
    {
        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage($message);

        $class::of('a', 1)->get($key);
    }

    /**
     * @return iterable<string, array{class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>>, mixed, string}>
     */
    public static function provideMissingKeys(): iterable
    {
        yield 'integer' => [HashMap::class, 1, 'Key 1 does not exist in the map'];
        yield 'string' => [ImmutableHashMap::class, 'b', 'Key "b" does not exist in the map'];
        yield 'object' => [HashMap::class, new Word('a'), 'The key of type "' . Word::class . '" does not exist'];
        yield 'null' => [ImmutableHashMap::class, null, 'The key of type "null" does not exist'];
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testAnUnhashableKeyIsRejected(string $class): void
    {
        $key = new Unhashable();
        $calls = [
            static fn () => $class::of($key, 1),
            static fn () => $class::ofEntries(new Entry($key, 1)),
            static fn () => $class::from([])->get($key),
            static fn () => $class::from([])->getOrDefault($key, 1),
            static fn () => $class::from([])->containsKey($key),
        ];

        foreach ($calls as $index => $call) {
            try {
                $call();
                self::fail("Call $index was not rejected.");
            } catch (UnhashableException $exception) {
                self::assertStringContainsString(Unhashable::class, $exception->getMessage());
            }
        }
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testKeysValuesAndEntriesAreCollections(string $class): void
    {
        $word = new Word('b');
        $map = $class::of($word, 2, 'a', 1, 1.5, 1);
        $mutable = $class === HashMap::class;

        self::assertInstanceOf($mutable ? HashSet::class : ImmutableHashSet::class, $map->keySet());
        self::assertSame([$word, 'a', 1.5], $map->keySet()->toArray());
        self::assertTrue($map->keySet()->contains(new Word('B')));
        self::assertInstanceOf($mutable ? ArrayList::class : ImmutableArrayList::class, $map->values());
        self::assertSame([2, 1, 1], $map->values()->toArray());
        self::assertInstanceOf($mutable ? ArrayList::class : ImmutableArrayList::class, $map->entries());
        self::assertSame($word, $map->entries()->get(0)->key);
        self::assertSame(2, $map->entries()->get(0)->value);
        self::assertTrue($map->entries()->contains(new Entry(new Word('B'), 2)));
    }

    /**
     * @param Map<mixed, mixed> $map
     */
    #[DataProvider('provideMapPairs')]
    public function testEqualsIgnoresTheOrder(Map $map, ?Equable $other, bool $expected): void
    {
        self::assertSame($expected, $map->equals($other));
        self::assertSame($expected, Values::equals($other, $map));
    }

    /**
     * @return iterable<string, array{Map<mixed, mixed>, Equable|null, bool}>
     */
    public static function provideMapPairs(): iterable
    {
        yield 'equal entries' => [HashMap::of(new Word('a'), new Word('b')), HashMap::of(new Word('A'), new Word('B')), true];
        yield 'another order' => [HashMap::of('a', 1, 'b', 2), HashMap::of('b', 2, 'a', 1), true];
        yield 'mutable and immutable' => [HashMap::of('a', null), ImmutableHashMap::of('a', null), true];
        yield 'both empty' => [HashMap::from([]), ImmutableHashMap::from([]), true];
        yield 'unhashable values' => [HashMap::of('a', new Unhashable()), HashMap::of('a', new Unhashable()), true];
        yield 'another number of entries' => [HashMap::of('a', 1), HashMap::of('a', 1, 'b', 2), false];
        yield 'another value' => [HashMap::of('a', 1), HashMap::of('a', '1'), false];
        yield 'another key with null' => [HashMap::of('a', null), HashMap::of('b', null), false];
        yield 'another type of key' => [HashMap::of(1, 1), HashMap::of('1', 1), false];
        yield 'another equable' => [HashMap::from([]), ArrayList::of(), false];
        yield 'null' => [HashMap::from([]), null, false];
    }

    /**
     * @param class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>> $class
     */
    #[DataProvider('provideClasses')]
    public function testValuesAreFoundAfterUnserialize(string $class): void
    {
        $object = new stdClass();
        $map = $class::of($object, 'object', new Word('a'), 'word', '1', 'string', 1, 'integer');
        $serialized = serialize([$map, $object]);

        // Other objects take the identities that the original ones had.
        unset($map, $object);
        $others = [new stdClass(), new stdClass(), new stdClass()];

        $restored = unserialize($serialized);
        self::assertIsArray($restored);
        [$map, $object] = $restored;

        self::assertInstanceOf($class, $map);
        self::assertCount(4, $map);
        self::assertSame('object', $map->get($object));
        self::assertSame('word', $map->get(new Word('A')));
        self::assertSame('string', $map->get('1'));
        self::assertSame('integer', $map->get(1));
        self::assertFalse($map->containsKey($others[0]));
        self::assertStringNotContainsString('Ds\\', $serialized);
        self::assertStringNotContainsString('HashKey', $serialized);
    }

    /**
     * @return iterable<string, array{class-string<HashMap<mixed, mixed>|ImmutableHashMap<mixed, mixed>>}>
     */
    public static function provideClasses(): iterable
    {
        yield 'mutable' => [HashMap::class];
        yield 'immutable' => [ImmutableHashMap::class];
    }

    /**
     * @param list<array{mixed, mixed}> $expected
     * @param Map<mixed, mixed> $map
     */
    private static function assertEntries(array $expected, Map $map): void
    {
        $actual = [];
        foreach ($map as $key => $value) {
            $actual[] = [$key, $value];
        }

        self::assertSame($expected, $actual);
    }
}
