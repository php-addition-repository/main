<?php

declare(strict_types=1);

namespace Par\Comparison;

/**
 * An equable value with a hash, so that it can be found quickly between many other values.
 *
 * - Two equal values must have the same hash. Different values may have the same hash too, because `equals()` decides.
 * - The hash must not change while the value is an element of a set or a key of a map.
 *
 * Use exactly the properties that `equals()` compares, and combine them with {@see Values::hash()}:
 * `Values::hash([$this->street, $this->number])`.
 *
 * @template-covariant TEqual of Equable = Equable
 *
 * @extends Equable<TEqual>
 */
interface Hashable extends Equable
{
    /**
     * Returns the hash of this value.
     */
    public function hash(): int|string;
}
