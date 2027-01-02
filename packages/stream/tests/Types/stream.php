<?php

declare(strict_types=1);

namespace Par\Stream\Tests\Types;

use DateTimeImmutable;
use DateTimeInterface;
use Par\Collections\ArrayList;
use Par\Comparison\Comparators;
use Par\Stream\Stream;

use function PHPStan\Testing\assertType;

/**
 * @param Stream<DateTimeInterface> $dates
 */
function readsDates(Stream $dates): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string, int> $integers
 * @param Stream<string> $strings
 * @param Stream<DateTimeImmutable> $dates
 */
function streamTypes(string $string, int $integer, iterable $integers, Stream $strings, Stream $dates): void
{
    assertType('Par\Stream\Stream<string>', Stream::of($string, $string));
    assertType('Par\Stream\Stream<int|string>', Stream::of($string, $integer));
    assertType('Par\Stream\Stream<int>', Stream::from($integers));
    assertType('Par\Stream\Stream<string>', Stream::from($strings));
    assertType('Par\Stream\Stream<never>', Stream::empty());
    assertType('Par\Stream\Stream<int>', Stream::iterate(1, static fn (int $number): int => $number * 2));
    assertType('Par\Stream\Stream<float>', Stream::generate(static fn (): float => 0.5));
    assertType('Par\Stream\Stream<int|string>', Stream::concat(Stream::from($integers), $strings));

    assertType('Par\Stream\Stream<string>', $strings->filter(static function ($element): bool {
        assertType('string', $element);

        return $element !== '';
    }));
    assertType('Par\Stream\Stream<int<0, max>>', $strings->map(strlen(...)));
    assertType('Par\Stream\Stream<string>', $strings->flatMap(
        static fn (string $element): array => explode(',', $element)
    ));
    assertType('Par\Stream\Stream<string>', $strings->peek(static fn (string $element): int => 1));
    assertType('Par\Stream\Stream<string>', $strings->limit(1));
    assertType('Par\Stream\Stream<string>', $strings->skip(1));
    assertType('Par\Stream\Stream<string>', $strings->takeWhile(static fn (string $element): bool => true));
    assertType('Par\Stream\Stream<string>', $strings->dropWhile(static fn (string $element): bool => true));
    assertType('Par\Stream\Stream<string>', $strings->distinct());
    assertType('Par\Stream\Stream<string>', $strings->sorted(Comparators::strings()));

    assertType('list<string>', $strings->toArray());
    assertType('int', $strings->reduce(0, static fn (int $sum, string $element): int => $sum + strlen($element)));
    assertType('int<0, max>', $strings->count());
    assertType('Par\Types\Optional<string>', $strings->findFirst());
    assertType('Par\Types\Optional<string>', $strings->min(Comparators::strings()));
    assertType('Par\Types\Optional<string>', $strings->max(Comparators::strings()));
    assertType('Par\Collections\ArrayList<string>', ArrayList::from($strings));
    foreach ($strings as $index => $element) {
        assertType('int', $index);
        assertType('string', $element);
    }

    // A stream accepts a narrower type of element.
    readsDates($dates);
}
