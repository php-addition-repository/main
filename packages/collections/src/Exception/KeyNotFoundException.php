<?php

declare(strict_types=1);

namespace Par\Collections\Exception;

use OutOfBoundsException;

use function get_debug_type;
use function is_int;
use function is_string;
use function sprintf;

/**
 * Thrown when a map does not have the requested key.
 */
final class KeyNotFoundException extends OutOfBoundsException
{
    public static function forKey(mixed $key): self
    {
        return new self(match (true) {
            is_int($key) => sprintf('Key %d does not exist in the map', $key),
            is_string($key) => sprintf('Key "%s" does not exist in the map', $key),
            default => sprintf('The key of type "%s" does not exist in the map', get_debug_type($key)),
        });
    }
}
