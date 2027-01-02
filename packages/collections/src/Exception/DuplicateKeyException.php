<?php

declare(strict_types=1);

namespace Par\Collections\Exception;

use InvalidArgumentException;

use function get_debug_type;
use function is_int;
use function is_string;
use function sprintf;

/**
 * Thrown when a map is created from separate keys, and two of them are equal.
 */
final class DuplicateKeyException extends InvalidArgumentException
{
    public static function forKey(mixed $key): self
    {
        return new self(match (true) {
            is_int($key) => sprintf('Key %d is given more than once', $key),
            is_string($key) => sprintf('Key "%s" is given more than once', $key),
            default => sprintf('A key of type "%s" is given more than once', get_debug_type($key)),
        });
    }
}
