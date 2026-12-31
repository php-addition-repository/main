<?php

declare(strict_types=1);

namespace Par\Comparison\Tests\Types;

use DateTimeImmutable;
use Par\Comparison\Equable;
use Par\Comparison\Values;

use function PHPStan\Testing\assertType;

enum Suit
{
    case Hearts;
    case Spades;
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<string> $strings
 * @param list<'a'|'b'> $literals
 * @param iterable<Equable> $equables
 */
function narrowing(
    mixed $value,
    mixed $other,
    ?string $nullable,
    int|string $union,
    string $string,
    iterable $strings,
    array $literals,
    iterable $equables,
    Equable $equable,
    ?Equable $nullableEquable,
    DateTimeImmutable $date,
): void {
    if (Values::equals($value, $string)) {
        assertType('string', $value);
    } else {
        assertType('mixed', $value);
    }
    if (Values::equals($value, 'a')) {
        assertType("'a'", $value);
    }
    if (Values::equals($value, $other)) {
        assertType('mixed', $value);
    }
    if (Values::equals($nullable, null)) {
        assertType('null', $nullable);
    } else {
        assertType('string|null', $nullable);
    }
    if (Values::equals($union, $string)) {
        assertType('string', $union);
    } else {
        assertType('int|string', $union);
    }
    if (Values::equals($value, $equable)) {
        assertType('Par\Comparison\Equable', $value);
    }
    if (Values::equals($value, $nullableEquable)) {
        assertType('Par\Comparison\Equable|null', $value);
    }
    if (Values::equals($value, $date)) {
        assertType('object', $value);
    }
    if (Values::equals($value, Suit::Hearts)) {
        assertType('object', $value);
    }
    if (Values::equalsAnyIn($value, $strings)) {
        assertType('string', $value);
    }
    if (Values::equalsAnyIn($value, $literals)) {
        assertType("'a'|'b'", $value);
    }
    if (Values::equalsAnyIn($value, $equables)) {
        assertType('Par\Comparison\Equable', $value);
    }
    if (Values::equalsAnyOf($value, 'a', 1)) {
        assertType("1|'a'", $value);
    }
    if (Values::equalsAnyOf($value, $equable, 1)) {
        assertType('1|Par\Comparison\Equable', $value);
    }
    if (Values::equalsNoneIn($value, $strings)) {
        assertType('mixed', $value);
    } else {
        assertType('string', $value);
    }
    if (!Values::equalsNoneOf($value, 'a', 'b')) {
        assertType("'a'|'b'", $value);
    }
}
