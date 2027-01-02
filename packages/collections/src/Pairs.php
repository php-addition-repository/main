<?php

declare(strict_types=1);

namespace Par\Collections;

use ArgumentCountError;

use function count;
use function in_array;
use function sprintf;

/**
 * Reads the arguments of the `of()` method of maps, which are a key and a value in turn.
 *
 * @internal
 */
final class Pairs
{
    private const MAX_PAIRS = 4;

    private function __construct()
    {
    }

    /**
     * @param array<mixed> $arguments
     *
     * @return list<Entry<mixed, mixed>>
     *
     * @throws ArgumentCountError when a key has no value, or there are too many pairs
     */
    public static function toEntries(array $arguments): array
    {
        $count = count($arguments);
        // A named argument can leave a gap, which then has the default.
        if ($count % 2 !== 0 || in_array(Missing::Value, $arguments, true)) {
            throw new ArgumentCountError('Every key needs a value');
        }
        if ($count > 2 * self::MAX_PAIRS) {
            throw new ArgumentCountError(
                sprintf('Unable to create a map from more than %d pairs, use ofEntries() or from()', self::MAX_PAIRS)
            );
        }

        $entries = [];
        for ($index = 0; $index < $count; $index += 2) {
            $entries[] = new Entry($arguments[$index], $arguments[$index + 1]);
        }

        return $entries;
    }
}
