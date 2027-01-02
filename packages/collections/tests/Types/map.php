<?php

declare(strict_types=1);

namespace Par\Collections\Tests\Types;

use DateTimeImmutable;
use DateTimeInterface;
use Par\Collections\Entry;
use Par\Collections\HashMap;
use Par\Collections\ImmutableHashMap;
use Par\Collections\ImmutableMap;
use Par\Collections\Map;
use Par\Collections\MutableMap;

use function PHPStan\Testing\assertType;

/**
 * @param Map<string, DateTimeInterface> $dates
 */
function readsDatesByName(Map $dates): void
{
}

/**
 * @param ImmutableMap<string, DateTimeInterface> $dates
 */
function keepsDatesByName(ImmutableMap $dates): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param Map<string, int> $map
 * @param MutableMap<string, int> $mutable
 * @param ImmutableMap<string, int> $immutable
 * @param HashMap<string, DateTimeImmutable> $dates
 */
function mapTypes(
    string $string,
    int $integer,
    DateTimeImmutable $date,
    iterable $integers,
    Map $map,
    MutableMap $mutable,
    ImmutableMap $immutable,
    HashMap $dates,
): void {
    assertType('Par\Collections\HashMap<string, int>', HashMap::of($string, $integer));
    assertType('Par\Collections\HashMap<string, int>', HashMap::of($string, $integer, $string, $integer));
    assertType('Par\Collections\HashMap<int|string, int|null>', HashMap::of($string, $integer, $integer, null));
    assertType('Par\Collections\HashMap<string, int>', HashMap::from($integers));
    assertType('Par\Collections\HashMap<DateTimeImmutable, int>', HashMap::ofEntries(new Entry($date, $integer)));
    assertType('Par\Collections\ImmutableHashMap<string, int>', ImmutableHashMap::of($string, $integer));
    assertType('Par\Collections\ImmutableHashMap<string, int>', ImmutableHashMap::from($map));

    assertType('int', $map->get($string));
    assertType('int|null', $map->getOrDefault($string, null));
    assertType('Par\Collections\Set<string>', $map->keySet());
    assertType('Par\Collections\Sequence<int>', $map->values());
    assertType('string', $map->entries()->getFirst()->key);
    assertType('int', $map->entries()->getFirst()->value);
    foreach ($map as $key => $value) {
        assertType('string', $key);
        assertType('int', $value);
    }

    assertType('Par\Collections\MutableSet<string>', $mutable->keySet());
    assertType('Par\Collections\ImmutableMap<string, int>', $mutable->toImmutable());
    assertType('int', $mutable->computeIfAbsent($string, static function ($key): int {
        assertType('string', $key);

        return 1;
    }));

    assertType('Par\Collections\ImmutableMap<int|string, int|null>', $immutable->with($integer, null));
    assertType('Par\Collections\ImmutableMap<string, int>', $immutable->withAll($integers));
    assertType('Par\Collections\ImmutableMap<string, int>', $immutable->without($integer));
    assertType('Par\Collections\MutableMap<string, int>', $immutable->toMutable());

    assertType('Par\Collections\HashSet<string>', $dates->keySet());
    assertType('Par\Collections\ArrayList<DateTimeImmutable>', $dates->values());
    assertType('Par\Collections\ImmutableHashMap<string, DateTimeImmutable>', $dates->toImmutable());
    assertType('Par\Collections\HashMap<string, DateTimeImmutable>', $dates->toImmutable()->toMutable());

    // Maps that cannot be changed accept a narrower type of value.
    readsDatesByName($dates);
    keepsDatesByName($dates->toImmutable());
}
