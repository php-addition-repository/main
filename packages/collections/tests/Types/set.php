<?php

declare(strict_types=1);

namespace Par\Collections\Tests\Types;

use DateTimeImmutable;
use DateTimeInterface;
use Par\Collections\HashSet;
use Par\Collections\ImmutableHashSet;
use Par\Collections\ImmutableSet;
use Par\Collections\MutableSet;
use Par\Collections\Set;

use function PHPStan\Testing\assertType;

/**
 * @param ImmutableSet<DateTimeInterface> $dates
 */
function keepsUniqueDates(ImmutableSet $dates): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param Set<string> $set
 * @param MutableSet<string> $mutable
 * @param ImmutableSet<string> $immutable
 * @param HashSet<DateTimeImmutable> $dates
 */
function setTypes(
    string $string,
    int $integer,
    iterable $integers,
    Set $set,
    MutableSet $mutable,
    ImmutableSet $immutable,
    HashSet $dates,
): void {
    assertType('Par\Collections\HashSet<int|string>', HashSet::of($string, $integer));
    assertType('Par\Collections\HashSet<int>', HashSet::from($integers));
    assertType('Par\Collections\HashSet<string>', HashSet::from($set));
    assertType('Par\Collections\ImmutableHashSet<string>', ImmutableHashSet::of($string));
    assertType('Par\Collections\ImmutableHashSet<int>', ImmutableHashSet::from($integers));

    assertType('list<string>', $set->toArray());
    foreach ($set as $index => $element) {
        assertType('int', $index);
        assertType('string', $element);
    }

    assertType('Par\Collections\ImmutableSet<string>', $mutable->toImmutable());
    $mutable->removeIf(static function ($element): bool {
        assertType('string', $element);

        return $element === '';
    });

    assertType('Par\Collections\ImmutableSet<int|string>', $immutable->with($integer));
    assertType('Par\Collections\ImmutableSet<int|string>', $immutable->withAll($integers));
    assertType('Par\Collections\ImmutableSet<string>', $immutable->without($integer));
    assertType('Par\Collections\MutableSet<string>', $immutable->toMutable());

    assertType('Par\Collections\ImmutableHashSet<DateTimeImmutable>', $dates->toImmutable());
    assertType('Par\Collections\HashSet<DateTimeImmutable>', $dates->toImmutable()->toMutable());

    // Collections that cannot be changed accept a narrower type of element.
    readsDates($dates);
    keepsUniqueDates($dates->toImmutable());
}
