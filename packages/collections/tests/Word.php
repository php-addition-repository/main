<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Par\Comparison\Equable;
use Par\Comparison\Hashable;

/**
 * Equal regardless of case.
 *
 * @implements Hashable<Word>
 */
final readonly class Word implements Hashable
{
    public function __construct(public string $text)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->hash() === $other->hash();
    }

    public function hash(): string
    {
        return strtolower($this->text);
    }
}
