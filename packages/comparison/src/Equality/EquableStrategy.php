<?php

declare(strict_types=1);

namespace Par\Comparison\Equality;

use Par\Comparison\Equable;

/**
 * Two equable values decide their own equality. An equable value never equals a value that is not equable, because that
 * value cannot answer the same question in return.
 *
 * @internal
 */
final readonly class EquableStrategy implements EqualityStrategy
{
    public function equals(mixed $value, mixed $otherValue): ?bool
    {
        if ($value instanceof Equable && $otherValue instanceof Equable) {
            return $value->equals($otherValue);
        }

        return $value instanceof Equable || $otherValue instanceof Equable ? false : null;
    }
}
