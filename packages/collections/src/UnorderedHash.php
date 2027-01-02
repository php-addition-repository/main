<?php

declare(strict_types=1);

namespace Par\Collections;

use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Values;

use function is_int;
use function sort;

use const SORT_STRING;

/**
 * Makes a hash of values that does not depend on their order. Equal sets, and equal maps, need the same hash regardless of
 * their class.
 *
 * @internal
 */
final class UnorderedHash
{
    private function __construct()
    {
    }

    /**
     * @param iterable<mixed> $values
     *
     * @throws UnhashableException when a value is equable but not hashable
     */
    public static function of(iterable $values): int|string
    {
        $hashes = [];
        foreach ($values as $value) {
            $hash = Values::hash($value);
            // The prefix keeps 1 apart from '1' while sorting as text.
            $hashes[] = (is_int($hash) ? 'i' : 's') . $hash;
        }
        sort($hashes, SORT_STRING);

        return Values::hash($hashes);
    }
}
