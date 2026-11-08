<?php

declare(strict_types=1);

namespace Par\Comparison;

/**
 * The result of comparing two values.
 */
enum Order: int
{
    case Lesser = -1;
    case Equal = 0;
    case Greater = 1;
}
