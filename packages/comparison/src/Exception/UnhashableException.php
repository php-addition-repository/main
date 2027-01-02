<?php

declare(strict_types=1);

namespace Par\Comparison\Exception;

use InvalidArgumentException;
use Par\Comparison\Equable;
use Par\Comparison\Hashable;

use function get_debug_type;
use function sprintf;

/**
 * Thrown for an equable value that does not provide the hash that belongs to its equality.
 */
final class UnhashableException extends InvalidArgumentException
{
    public static function fromEquable(Equable $value): self
    {
        return new self(
            sprintf(
                'Unable to hash "%s": it defines its own equality, so it must implement "%s"',
                get_debug_type($value),
                Hashable::class
            )
        );
    }
}
