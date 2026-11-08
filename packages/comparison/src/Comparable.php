<?php

declare(strict_types=1);

namespace Par\Comparison;

use Par\Comparison\Exception\IncomparableException;

/**
 * An object that can compare itself with another comparable value.
 */
interface Comparable
{
    /**
     * Compares this value with another comparable value.
     *
     * Implementations decide which comparable values they support and should throw
     * {@see IncomparableException} for unsupported values.
     *
     * @throws IncomparableException when the values cannot be compared
     */
    public function compare(self $other): Order;
}
