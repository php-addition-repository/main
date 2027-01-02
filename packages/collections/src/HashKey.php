<?php

declare(strict_types=1);

namespace Par\Collections;

use Ds\Key;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function extension_loaded;
use function is_bool;
use function is_int;
use function is_string;

/**
 * Makes `Ds\Set` and `Ds\Map` find a value with {@see Values}. They do not know the equality of par/comparison themselves.
 *
 * @internal Users must never see a key. Everything that returns an element must unwrap it first.
 */
final readonly class HashKey implements Key
{
    /**
     * Calculated at once, because the polyfill does not ask for it and would then accept a value without a hash.
     */
    private int|string $hash;

    private function __construct(private mixed $value)
    {
        $this->hash = Values::hash($value);
    }

    /**
     * Returns the key for a value.
     *
     * @throws UnhashableException when the value is equable but not hashable
     */
    public static function wrap(mixed $value): mixed
    {
        // The extension compares these values with `===` too, so they do not need the extra object. The polyfill cannot
        // compare a key that is an object with one that is not, so it only gets objects.
        if (
            extension_loaded('ds')
            && (is_int($value) || is_string($value) || is_bool($value) || $value === null)
        ) {
            return $value;
        }

        return new self($value);
    }

    /**
     * Returns the value of a key.
     */
    public static function unwrap(mixed $key): mixed
    {
        return $key instanceof self ? $key->value : $key;
    }

    public function hash(): int|string
    {
        return $this->hash;
    }

    public function equals(mixed $other): bool
    {
        return $other instanceof self
            && $this->hash === $other->hash
            && Values::equals($this->value, $other->value);
    }
}
