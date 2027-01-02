<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use Closure;
use Par\Comparison\Comparator;
use Par\Comparison\Comparators;
use Par\Comparison\Order;

use function strlen;

/**
 * A comparator without a closure, so it can be serialized.
 *
 * @implements Comparator<string>
 */
final readonly class ByLength implements Comparator
{
    public function __invoke(mixed $value, mixed $otherValue): int
    {
        return $this->compare($value, $otherValue)->value;
    }

    public function compare(mixed $value, mixed $otherValue): Order
    {
        return Order::from(strlen($value) <=> strlen($otherValue));
    }

    public function reversed(): Comparator
    {
        return Comparators::with($this(...))->reversed();
    }

    public function then(Comparator $nextComparator): Comparator
    {
        return Comparators::with($this(...))->then($nextComparator);
    }

    public function using(Closure $extractor): Comparator
    {
        return Comparators::with($this(...))->using($extractor);
    }
}
