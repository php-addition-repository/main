<?php

declare(strict_types=1);

namespace Par\Collections\Tests\Types;

use DateTimeImmutable;
use DateTimeInterface;
use Par\Collections\ArrayList;
use Par\Collections\Collection;
use Par\Collections\ImmutableArrayList;
use Par\Collections\ImmutableSequence;
use Par\Collections\MutableSequence;
use Par\Collections\Sequence;

use function PHPStan\Testing\assertType;

/**
 * @param Collection<DateTimeInterface> $dates
 */
function readsDates(Collection $dates): void
{
}

/**
 * @param ImmutableSequence<DateTimeInterface> $dates
 */
function keepsDates(ImmutableSequence $dates): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param Sequence<string> $sequence
 * @param MutableSequence<string> $mutable
 * @param ImmutableSequence<string> $immutable
 * @param ArrayList<DateTimeImmutable> $dates
 */
function sequenceTypes(
    string $string,
    int $integer,
    iterable $integers,
    Sequence $sequence,
    MutableSequence $mutable,
    ImmutableSequence $immutable,
    ArrayList $dates,
): void {
    assertType('Par\Collections\ArrayList<string>', ArrayList::of($string, $string));
    assertType('Par\Collections\ArrayList<int|string>', ArrayList::of($string, $integer));
    assertType('Par\Collections\ArrayList<int>', ArrayList::from($integers));
    assertType('Par\Collections\ArrayList<string>', ArrayList::from($sequence));
    assertType('Par\Collections\ImmutableArrayList<string>', ImmutableArrayList::of($string));
    assertType('Par\Collections\ImmutableArrayList<int>', ImmutableArrayList::from($integers));

    assertType('string', $sequence->get(0));
    assertType('string', $sequence->getFirst());
    assertType('int|null', $sequence->indexOf($integer));
    assertType('list<string>', $sequence->toArray());
    assertType('Par\Stream\Stream<string>', $sequence->stream());
    assertType('Par\Stream\Stream<DateTimeImmutable>', $dates->stream());
    assertType('Par\Collections\Sequence<string>', $sequence->reversed());
    foreach ($sequence as $index => $element) {
        assertType('int', $index);
        assertType('string', $element);
    }

    assertType('string', $mutable->removeFirst());
    assertType('Par\Collections\MutableSequence<string>', $mutable->subList(0, 1));
    assertType('Par\Collections\ImmutableSequence<string>', $mutable->toImmutable());
    $mutable->removeIf(static function ($element): bool {
        assertType('string', $element);

        return $element === '';
    });

    assertType('Par\Collections\ImmutableSequence<int|string>', $immutable->with($integer));
    assertType('Par\Collections\ImmutableSequence<int|string>', $immutable->withAll($integers));
    assertType('Par\Collections\ImmutableSequence<string>', $immutable->without($integer));
    assertType('Par\Collections\MutableSequence<string>', $immutable->toMutable());

    assertType('Par\Collections\ArrayList<DateTimeImmutable>', $dates->reversed());
    assertType('Par\Collections\ImmutableArrayList<DateTimeImmutable>', $dates->toImmutable());
    assertType('Par\Collections\ArrayList<DateTimeImmutable>', $dates->toImmutable()->toMutable());

    // Collections that cannot be changed accept a narrower type of element.
    readsDates($dates);
    keepsDates($dates->toImmutable());
}
