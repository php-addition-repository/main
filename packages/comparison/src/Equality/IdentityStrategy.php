<?php

declare(strict_types=1);

namespace Par\Comparison\Equality;

/**
 * Identical values are equal. Values that are not identical are left to other strategies.
 *
 * @internal
 */
final readonly class IdentityStrategy implements EqualityStrategy
{
    public function equals(mixed $value, mixed $otherValue): ?bool
    {
        return $value === $otherValue ? true : null;
    }
}
