<?php

declare(strict_types=1);

namespace Par\Comparison;

/**
 * An object that can determine whether another equable value is equal to it.
 *
 * Implementations should provide symmetric equality: if one value considers another equal,
 * the other value should consider it equal as well.
 */
interface Equable
{
    /**
     * Determines whether the other value is equal to this value.
     *
     * @param self|null $other The other equable value, or null
     */
    public function equals(?self $other): bool;
}
