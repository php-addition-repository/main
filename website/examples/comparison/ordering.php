<?php

declare(strict_types=1);

// #region implement
use Par\Comparison\Comparable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;

final readonly class Version implements Comparable
{
    public function __construct(public int $number)
    {
    }

    public function compare(Comparable $other): Order
    {
        if (!$other instanceof self) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->number <=> $other->number);
    }
}
// #endregion implement

final readonly class Priority implements Comparable
{
    public function compare(Comparable $other): Order
    {
        return Order::Equal;
    }
}

// #region compare
$first = new Version(1);
$second = new Version(2);

var_dump($first->compare($second));  // => enum(Par\Comparison\Order::Lesser)
var_dump($second->compare($first));  // => enum(Par\Comparison\Order::Greater)
// #endregion compare

// #region sort
$versions = [new Version(3), new Version(1), new Version(2)];

usort($versions, fn (Version $a, Version $b): int => $a->compare($b)->value);

echo implode(', ', array_column($versions, 'number'));  // => 1, 2, 3
// #endregion sort

echo PHP_EOL;

// #region invert
var_dump($first->compare($second)->invert());  // => enum(Par\Comparison\Order::Greater)
// #endregion invert

// #region incomparable
try {
    $first->compare(new Priority());
} catch (IncomparableException $exception) {
    echo $exception->getMessage();  // => Unable to compare "Version" and "Priority"
}
// #endregion incomparable
