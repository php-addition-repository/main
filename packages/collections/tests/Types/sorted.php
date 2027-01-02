<?php

declare(strict_types=1);

namespace Par\Collections\Tests\Types;

use DateTimeImmutable;
use Par\Collections\ArraySortedMap;
use Par\Collections\ArraySortedSet;
use Par\Collections\ImmutableArraySortedMap;
use Par\Collections\ImmutableArraySortedSet;
use Par\Collections\ImmutableSortedMap;
use Par\Collections\ImmutableSortedSet;
use Par\Collections\MutableSortedMap;
use Par\Collections\MutableSortedSet;
use Par\Collections\SortedMap;
use Par\Collections\SortedSet;
use Par\Comparison\Comparators;

use function PHPStan\Testing\assertType;

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param SortedSet<string> $set
 * @param MutableSortedSet<string> $mutableSet
 * @param ImmutableSortedSet<string> $immutableSet
 * @param ArraySortedSet<DateTimeImmutable> $dates
 * @param SortedMap<string, int> $map
 * @param MutableSortedMap<string, int> $mutableMap
 * @param ImmutableSortedMap<string, int> $immutableMap
 */
function sortedTypes(
    string $string,
    int $integer,
    iterable $integers,
    SortedSet $set,
    MutableSortedSet $mutableSet,
    ImmutableSortedSet $immutableSet,
    ArraySortedSet $dates,
    SortedMap $map,
    MutableSortedMap $mutableMap,
    ImmutableSortedMap $immutableMap,
): void {
    assertType('Par\Collections\ArraySortedSet<int>', ArraySortedSet::of($integer));
    assertType('Par\Collections\ArraySortedSet<int>', ArraySortedSet::from($integers, Comparators::integers()));
    // The set keeps the type of its elements, also when the comparator accepts more types.
    assertType('Par\Collections\ArraySortedSet<string>', ArraySortedSet::from($set, Comparators::strings()));
    assertType('Par\Collections\ArraySortedSet<int>', ArraySortedSet::orderedBy(Comparators::integers()));
    assertType('Par\Collections\ImmutableArraySortedSet<string>', ImmutableArraySortedSet::of($string));

    assertType('string', $set->getFirst());
    assertType('Par\Types\Optional<string>', $set->floor($string));
    assertType('Par\Collections\SortedSet<string>', $set->headSet($string));
    assertType('Par\Collections\MutableSortedSet<string>', $mutableSet->subSet($string, $string));
    assertType('string', $mutableSet->removeFirst());
    assertType('Par\Collections\ImmutableSortedSet<string>', $mutableSet->toImmutable());
    assertType('Par\Collections\ImmutableSortedSet<int|string>', $immutableSet->with($integer));
    assertType('Par\Collections\MutableSortedSet<string>', $immutableSet->toMutable());
    assertType('Par\Collections\ArraySortedSet<DateTimeImmutable>', $dates->reversed());
    assertType('Par\Collections\ImmutableArraySortedSet<DateTimeImmutable>', $dates->toImmutable());

    assertType('Par\Collections\ArraySortedMap<string, int>', ArraySortedMap::of($string, $integer));
    assertType('Par\Collections\ArraySortedMap<string, int>', ArraySortedMap::from($integers, Comparators::strings()));
    assertType(
        'Par\Collections\ImmutableArraySortedMap<int, string>',
        ImmutableArraySortedMap::orderedBy(Comparators::integers())->with($integer, $string)
    );

    assertType('int', $map->getFirstEntry()->value);
    assertType('Par\Types\Optional<Par\Collections\Entry<string, int>>', $map->floorEntry($string));
    assertType('Par\Collections\SortedMap<string, int>', $map->tailMap($string));
    assertType('Par\Collections\SortedSet<string>', $map->keySet());
    assertType('Par\Collections\MutableSortedSet<string>', $mutableMap->keySet());
    assertType('Par\Collections\MutableSequence<int>', $mutableMap->values());
    assertType('string', $mutableMap->removeFirstEntry()->key);
    assertType('Par\Collections\ImmutableSortedMap<int|string, int|null>', $immutableMap->with($integer, null));
    assertType('Par\Collections\MutableSortedMap<string, int>', $immutableMap->toMutable());

    // Collections that cannot be changed accept a narrower type of element.
    readsDates($dates);
    keepsUniqueDates($dates->toImmutable());
}
