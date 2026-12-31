<?php

declare(strict_types=1);

namespace Par\Comparison\Equality;

use Par\Comparison\Values;

/**
 * Decides equality for one kind of value.
 *
 * {@see Values::equals()} asks its strategies in order and uses the first answer that is not null.
 *
 * Implementations must be symmetric. They must also respect the PHPStan assertions on {@see Values::equals()}: a
 * non-object value can only equal a value of the same type, and an object can only equal another object.
 *
 * @internal
 */
interface EqualityStrategy
{
    /**
     * Determines whether two values are equal.
     *
     * @return bool|null null when this strategy does not apply to the values
     */
    public function equals(mixed $value, mixed $otherValue): ?bool;
}
