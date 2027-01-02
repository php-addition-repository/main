<?php

declare(strict_types=1);

namespace Par\Comparison\Ordering;

use Closure;
use Par\Comparison\Comparator;
use Par\Comparison\Order;

use function is_int;

/**
 * Determines the order with a closure.
 *
 * @internal
 *
 * @template-contravariant TValue
 *
 * @implements Comparator<TValue>
 */
final readonly class ClosureComparator implements Comparator
{
    /**
     * @param Closure(TValue, TValue): (int|Order) $callback
     */
    public function __construct(private Closure $callback)
    {
    }

    public function __invoke(mixed $value, mixed $otherValue): int
    {
        return $this->compare($value, $otherValue)->value;
    }

    public function compare(mixed $value, mixed $otherValue): Order
    {
        $order = ($this->callback)($value, $otherValue);

        // Like usort(), only look at the sign of an integer.
        return is_int($order) ? Order::from($order <=> 0) : $order;
    }

    public function reversed(): Comparator
    {
        return new self(
            fn (mixed $value, mixed $otherValue): Order => $this->compare($value, $otherValue)->invert()
        );
    }

    public function then(Comparator $nextComparator): Comparator
    {
        return new self(
            function (mixed $value, mixed $otherValue) use ($nextComparator): Order {
                $order = $this->compare($value, $otherValue);

                return $order === Order::Equal ? $nextComparator->compare($value, $otherValue) : $order;
            }
        );
    }

    public function using(Closure $extractor): Comparator
    {
        return new self(
            fn (mixed $item, mixed $otherItem): Order => $this->compare($extractor($item), $extractor($otherItem))
        );
    }
}
