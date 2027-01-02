<?php

declare(strict_types=1);

namespace Par\Collections;

/**
 * Stands for a value that is not there, so that `null` stays an ordinary value.
 *
 * @internal
 */
enum Missing
{
    case Value;
}
