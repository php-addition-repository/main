<?php

declare(strict_types=1);

namespace Par\Comparison;

/**
 * An object that can determine whether another equable value is equal to it.
 *
 * Implementations should provide symmetric equality: if one value considers another equal,
 * the other value should consider it equal as well.
 *
 * Declare which values an implementation can be equal to with `@implements Equable<UserId>`. Static analysis then knows
 * the type of a value after a match. Without a declaration, that type is `Equable`.
 *
 * @template-covariant TEqual of Equable = Equable
 */
interface Equable
{
    /**
     * Determines whether the other value is equal to this value.
     *
     * @param self|null $other The other equable value, or null
     *
     * @phpstan-assert-if-true =TEqual $other
     */
    public function equals(?self $other): bool;
}
