<?php

declare(strict_types=1);

namespace Par\Collections\Exception;

use OutOfBoundsException;

/**
 * Thrown when an element is requested from a collection without elements.
 */
final class EmptyCollectionException extends OutOfBoundsException
{
    public static function create(): self
    {
        return new self('The collection is empty');
    }
}
