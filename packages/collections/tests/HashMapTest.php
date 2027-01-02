<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\AbstractMap;
use Par\Collections\HashKey;
use Par\Collections\HashMap;

#[CoversClass(HashMap::class)]
#[CoversClass(AbstractMap::class)]
#[CoversClass(HashKey::class)]
final class HashMapTest extends TestCase
{
    public function testPutKeepsTheExistingKeyAndItsPlace(): void
    {
        $word = new Word('a');
        /** @var HashMap<Word|string, int> $map */
        $map = HashMap::of($word, 1, 'b', 2);

        $map->put(new Word('A'), 3);
        $map->put('c', 4);
        $map->putAll(HashMap::of(new Word('A'), 5, 'd', 6));
        $map->putAll(['b' => 7]);

        self::assertSame([$word, 'b', 'c', 'd'], $map->keySet()->toArray());
        self::assertSame([5, 7, 4, 6], $map->values()->toArray());
    }

    public function testPutAllPutsNothingWhenTheIterableFails(): void
    {
        $map = HashMap::from(['a' => 1]);
        $failing = static function (): Generator {
            yield 'a' => 2;

            throw new LogicException();
        };

        try {
            $map->putAll($failing());
            self::fail('The exception was not passed on.');
        } catch (LogicException) {
            self::assertSame(1, $map->get('a'));
        }
    }

    public function testPutIfAbsentKeepsAnExistingValue(): void
    {
        /** @var HashMap<string, int|null> $map */
        $map = HashMap::of('a', null);

        self::assertFalse($map->putIfAbsent('a', 1));
        self::assertTrue($map->putIfAbsent('b', 2));
        self::assertSame([null, 2], $map->values()->toArray());
    }

    public function testComputeIfAbsentOnlyCallsTheCallbackForAMissingKey(): void
    {
        /** @var HashMap<string, string|null> $map */
        $map = HashMap::of('a', null);
        $calls = 0;
        $callback = static function (string $key) use (&$calls): string {
            $calls++;

            return "value of $key";
        };

        self::assertNull($map->computeIfAbsent('a', $callback));
        self::assertSame('value of b', $map->computeIfAbsent('b', $callback));
        $map->computeIfAbsent('b', $callback);
        self::assertSame(1, $calls);
        self::assertSame('value of b', $map->get('b'));
    }

    public function testRemovesAnEqualKey(): void
    {
        $map = HashMap::of(new Word('a'), null, new Word('b'), 1);

        self::assertTrue($map->remove(new Word('A')));
        self::assertFalse($map->remove(new Word('A')));
        self::assertFalse($map->remove('b'));
        self::assertSame([1], $map->values()->toArray());

        $map->clear();
        self::assertTrue($map->isEmpty());
    }

    public function testALoopIsNotAffectedByChanges(): void
    {
        $map = HashMap::from(['a' => 1, 'b' => 2]);
        $seen = [];

        foreach ($map as $key => $value) {
            $seen[$key] = $value;
            $map->remove($key);
            $map->put("new $key", $value);
        }

        self::assertSame(['a' => 1, 'b' => 2], $seen);
        self::assertSame(['new a', 'new b'], $map->keySet()->toArray());
    }

    public function testCopiesAreIndependent(): void
    {
        $map = HashMap::from(['a' => 1]);
        $clone = clone $map;
        $copy = HashMap::from($map);
        $immutable = $map->toImmutable();
        $keys = $map->keySet();
        $values = $map->values();

        $map->put('a', 2);
        $clone->put('b', 3);
        $keys->add('c');
        $values->add(4);

        self::assertSame(['a' => 2], iterator_to_array($map));
        self::assertSame(['a' => 1, 'b' => 3], iterator_to_array($clone));
        self::assertSame(['a' => 1], iterator_to_array($copy));
        self::assertSame(['a' => 1], iterator_to_array($immutable));
    }
}
