# `par/comparison`

Comparison contracts and ordering primitives for PHP 8.3 and newer 8.x releases.

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome. The `php-addition-repository/comparison` repository is a read-only copy.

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

/**
 * @implements Equable<UserId>
 */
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

`@implements Equable<UserId>` is optional and tells PHPStan which values this class can be equal to. After
`$id->equals($other)` returns true, PHPStan then knows that `$other` is a `UserId`. When different classes can be equal,
name the interface they share. Without the declaration, PHPStan only knows that the value is `Equable`.

## Comparing mixed values

`Values` compares values of any type:

```php
use Par\Comparison\Values;

Values::equals(1, 1);                               // true
Values::equals(1, '1');                             // false
Values::equals(new UserId('a'), new UserId('a'));   // true, uses UserId::equals()

Values::equalsAnyOf($status, 'draft', 'review');    // equals at least one value
Values::equalsNoneOf($status, 'draft', 'review');   // equals none of the values
Values::equalsAnyIn($status, $statuses);            // the same, for any iterable
Values::equalsNoneIn($status, $statuses);
```

`Values::equals()` applies these rules:

- Scalars, arrays, `null` and ordinary objects are compared with `===`, so there is no type coercion and two separate
  object instances are not equal.
- When both values implement `Equable`, the first value's `equals()` decides. This is why custom equality must be
  symmetric: otherwise the result depends on the argument order. An `Equable` never equals a value that does not
  implement `Equable`.
- Date-times are equal when their concrete class, timezone and moment in time, including microseconds, are the same. The
  same moment in two timezones is therefore not equal, unlike with PHP's `==`. When a local time repeats because daylight
  saving time ends, its two occurrences are not equal either.

Without any values to compare with, the `Any` helpers return `false` and the `None` helpers return `true`. The iterable
helpers stop at the first match, which leaves a generator partly consumed.

PHPStan narrows the type of the first value after a match. For example, `$value` is a `string` inside
`if (Values::equals($value, $string))`. When the other value is `Equable`, `$value` gets the type declared with
`@implements Equable<...>`. Any other object only narrows to `object`.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
