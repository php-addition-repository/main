<?php

declare(strict_types=1);

namespace Par\Stream\Exception;

use LogicException;

/**
 * Thrown when a stream is used again after a step or a result.
 */
final class StreamAlreadyUsedException extends LogicException
{
    public static function create(): self
    {
        return new self('The stream is already used. Create a new stream from the source to go over it again');
    }
}
