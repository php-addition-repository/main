<?php

declare(strict_types=1);

namespace Par\Comparison\Tests\Types;

use Par\Comparison\Equable;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

use function PHPStan\Testing\assertType;

/**
 * @implements Hashable<Sku>
 */
final readonly class Sku implements Hashable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function hash(): int|string
    {
        return Values::hash($this->value);
    }
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 */
function hashableTypes(mixed $value, ?Equable $other, Sku $sku): void
{
    assertType('int|string', $sku->hash());
    assertType('int|string', Values::hash($value));

    // The type argument of Hashable is passed on to Equable.
    if ($sku->equals($other)) {
        assertType(Sku::class, $other);
    }
    if (Values::equals($value, $sku)) {
        assertType(Sku::class, $value);
    }
}
