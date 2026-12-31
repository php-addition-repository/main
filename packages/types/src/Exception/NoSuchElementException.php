<?php

declare(strict_types=1);

namespace Par\Types\Exception;

use RuntimeException;

/**
 * Thrown when a value is retrieved that is not present.
 */
final class NoSuchElementException extends RuntimeException
{
    public static function emptyOptional(): self
    {
        return new self('Unable to get a value from an empty optional');
    }
}
