<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Par\Comparison\Equable;

/**
 * Defines its own equality, but not the hash that belongs to it.
 *
 * @implements Equable<Unhashable>
 */
final class Unhashable implements Equable
{
    public function equals(?Equable $other): bool
    {
        return $other instanceof self;
    }
}
