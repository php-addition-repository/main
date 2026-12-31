<?php

declare(strict_types=1);

namespace Par\Comparison\Tests\Types;

use Par\Comparison\Equable;
use Par\Comparison\Values;

use function PHPStan\Testing\assertType;

/**
 * @implements Equable<UserId>
 */
final readonly class UserId implements Equable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}

/**
 * @extends Equable<Money>
 */
interface Money extends Equable
{
    public function cents(): int;
}

final readonly class Price implements Money
{
    public function __construct(private int $cents)
    {
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof Money && $this->cents === $other->cents();
    }
}

final class Undeclared implements Equable
{
    public function equals(?Equable $other): bool
    {
        return $other === $this;
    }
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param iterable<UserId> $ids
 */
function equableNarrowing(
    mixed $value,
    ?Equable $other,
    UserId $id,
    ?UserId $nullableId,
    Price $price,
    Undeclared $undeclared,
    iterable $ids,
): void {
    if ($id->equals($other)) {
        assertType(UserId::class, $other);
    } else {
        assertType('Par\Comparison\Equable|null', $other);
    }
    if ($id->equals($nullableId)) {
        assertType(UserId::class, $nullableId);
    } else {
        assertType('Par\Comparison\Tests\Types\UserId|null', $nullableId);
    }
    if ($price->equals($other)) {
        assertType(Money::class, $other);
    }
    if ($undeclared->equals($other)) {
        assertType(Equable::class, $other);
    }

    if (Values::equals($value, $id)) {
        assertType(UserId::class, $value);
    } else {
        assertType('mixed', $value);
    }
    if (Values::equals($value, $nullableId)) {
        assertType('Par\Comparison\Tests\Types\UserId|null', $value);
    }
    if (Values::equals($value, $price)) {
        assertType(Money::class, $value);
    }
    if (Values::equals($value, $undeclared)) {
        assertType(Equable::class, $value);
    }
    if (Values::equalsAnyIn($value, $ids)) {
        assertType(UserId::class, $value);
    }
    if (Values::equalsAnyOf($value, $id, 'none', null)) {
        assertType("'none'|Par\Comparison\Tests\Types\UserId|null", $value);
    }
    if (!Values::equalsNoneIn($value, $ids)) {
        assertType(UserId::class, $value);
    }
    if (!Values::equalsNoneOf($value, $id)) {
        assertType(UserId::class, $value);
    }
}
