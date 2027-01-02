<?php

declare(strict_types=1);

namespace Par\Stream\Tests;

use Par\Comparison\Equable;
use Par\Comparison\Hashable;

/**
 * Equal regardless of case. Every tag has the same hash, so that only `equals()` can tell them apart.
 *
 * @implements Hashable<Tag>
 */
final readonly class Tag implements Hashable
{
    public function __construct(public string $name)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && strtolower($this->name) === strtolower($other->name);
    }

    public function hash(): int
    {
        return 1;
    }
}
