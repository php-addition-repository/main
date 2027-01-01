<?php

declare(strict_types=1);

namespace Par\Types\Tests\Types;

use ArrayObject;
use Generator;
use LogicException;
use Par\Comparison\Equable;
use Par\Comparison\Values;
use Par\Types\Optional;

use function PHPStan\Testing\assertType;

/**
 * @param Optional<int|string> $optional
 */
function acceptsWiderOptional(Optional $optional): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param list<string|null> $strings
 * @param Generator<int, int> $generator
 * @param ArrayObject<int, string> $aggregate
 * @param Optional<string> $optional
 */
function optionalTypes(
    mixed $value,
    string $string,
    ?string $nullable,
    array $strings,
    Generator $generator,
    ArrayObject $aggregate,
    Optional $optional,
    ?Equable $other,
): void {
    assertType('Par\Types\Optional<never>', Optional::empty());
    assertType('Par\Types\Optional<mixed>', Optional::fromNullable($value));
    assertType('Par\Types\Optional<string>', Optional::fromNullable($string));
    assertType('Par\Types\Optional<string>', Optional::fromNullable($nullable));
    assertType('Par\Types\Optional<string>', Optional::fromCurrent($strings));
    assertType('Par\Types\Optional<int>', Optional::fromCurrent($generator));
    assertType('Par\Types\Optional<string>', Optional::fromCurrent($aggregate));
    assertType('string', $optional->get());
    assertType(
        'Par\Types\Optional<string>',
        $optional->withDefaultException(static fn (): LogicException => new LogicException()),
    );

    acceptsWiderOptional($optional);
    acceptsWiderOptional(Optional::empty());

    if ($optional->equals($other)) {
        assertType('Par\Types\Optional<mixed>', $other);
    } else {
        assertType('Par\Comparison\Equable|null', $other);
    }
    if (Values::equals($value, $optional)) {
        assertType('Par\Types\Optional<mixed>', $value);
    }

    assertType('Par\Types\Optional<int<0, max>>', $optional->map(strlen(...)));
    assertType('Par\Types\Optional<string>', $optional->map(static fn (string $item): ?string => $nullable));
    $optional->map(static function ($item): string {
        assertType('string', $item);

        return $item;
    });
    assertType('Par\Types\Optional<string>', $optional->filter(static fn (string $item): bool => $item !== ''));
    assertType('Par\Types\Optional<int<0, max>>', $optional->map(strlen(...), true));
    assertType(
        'Par\Types\Optional<string>',
        $optional->filter(static fn (string $item): bool => $item !== '', static fn () => new LogicException()),
    );
    $optional->ifPresent(static function ($item): void {
        assertType('string', $item);
    });
    assertType('string|null', $optional->orElse(null));
    assertType('string', $optional->orElse($string));
    assertType('int<1, 9>|string', $optional->orElseGet(static fn (): int => random_int(1, 9)));
    assertType('string', $optional->orElseThrow(static fn (): LogicException => new LogicException()));
}
