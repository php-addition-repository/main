<?php

declare(strict_types=1);

namespace Par\Collections\Exception;

use OutOfBoundsException;

use function sprintf;

/**
 * Thrown when a sequence does not have the requested index.
 */
final class IndexOutOfBoundsException extends OutOfBoundsException
{
    public static function forIndex(int $index, int $count): self
    {
        return new self(sprintf('Index %d does not exist in a sequence with %d element(s)', $index, $count));
    }

    public static function forRange(int $from, int $to, int $count): self
    {
        return new self(
            sprintf('The range from %d to %d does not exist in a sequence with %d element(s)', $from, $to, $count)
        );
    }
}
