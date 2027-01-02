<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

/**
 * A key of a map with its value. Two entries are equal when their keys and their values are equal.
 *
 * @template-covariant K
 * @template-covariant V
 *
 * @implements Hashable<Entry<mixed, mixed>>
 */
final readonly class Entry implements Hashable
{
    /**
     * @param K $key
     * @param V $value
     */
    public function __construct(public mixed $key, public mixed $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && Values::equals($this->key, $other->key)
            && Values::equals($this->value, $other->value);
    }

    /**
     * @throws UnhashableException when the key or value is equable but not hashable
     */
    public function hash(): int|string
    {
        return Values::hash([$this->key, $this->value]);
    }
}
