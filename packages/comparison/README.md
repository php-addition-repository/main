# `par/comparison`

Comparison contracts and ordering primitives for PHP 8.3 and newer 8.x releases.

## Installation

```sh
composer require par/comparison
```

## Ordering

Implement `Comparable` with the interface type in the parameter declaration. The contract permits implementations to
compare compatible objects from different classes; throw `IncomparableException` when a `Comparable` operand is not
supported.

```php
use Par\Comparison\Comparable;
use Par\Comparison\Order;
use Par\Comparison\Exception\IncomparableException;

final class Version implements Comparable
{
    public function __construct(private readonly int $number)
    {
    }

    public function compare(Comparable $other): Order
    {
        if (!$other instanceof self) {
            throw IncomparableException::fromValues($this, $other);
        }

        return match ($this->number <=> $other->number) {
            -1 => Order::Lesser,
            0 => Order::Equal,
            1 => Order::Greater,
        };
    }
}
```

`Order` has the `Lesser`, `Equal`, and `Greater` cases. Since `Comparable::compare()` accepts a `Comparable`, passing a
non-`Comparable` value or `null` is rejected by PHP's type system before the implementation runs.

## Equality

Implement `Equable` with a nullable interface-typed parameter. Custom equality implementations should be symmetric: if
`$a->equals($b)` is true, `$b->equals($a)` should also be true.

```php
use Par\Comparison\Equable;

final class UserId implements Equable
{
    public function __construct(private readonly string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
```

`null` is accepted by `Equable::equals()` and should be handled by the implementation. Other values that do not
implement `Equable` are rejected by PHP's type system.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
