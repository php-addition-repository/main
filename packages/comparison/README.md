# `par/comparison`

Compare PHP objects by what they represent, not by instance. This package has contracts for equality and ordering, and
helpers that compare and sort values of any type without coercion.

**[Read the documentation](https://php-addition-repository.github.io/main/comparison/)**

## Installation

```sh
composer require par/comparison
```

This requires PHP 8.3 or a newer 8.x release.

## Example

```php
use Par\Comparison\Equable;
use Par\Comparison\Values;

/**
 * @implements Equable<EmailAddress>
 */
final readonly class EmailAddress implements Equable
{
    public function __construct(public string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && strtolower($this->value) === strtolower($other->value);
    }
}

$address = new EmailAddress('ada@example.com');

Values::equals($address, new EmailAddress('Ada@Example.com')); // true
Values::equals($address, null);                                // false
Values::equals(1, '1');                                        // false
```

## Learn more

- [Why equality by value?](https://php-addition-repository.github.io/main/comparison/why-equality)
- [Ordering](https://php-addition-repository.github.io/main/comparison/ordering) with `Comparable` and `Order`
- [Sorting](https://php-addition-repository.github.io/main/comparison/sorting) with `Comparator` and `Comparators`
- [Equality](https://php-addition-repository.github.io/main/comparison/equality) with `Equable`
- [Hashing](https://php-addition-repository.github.io/main/comparison/hashing) with `Hashable`
- [Comparing mixed values](https://php-addition-repository.github.io/main/comparison/values) with `Values`
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome. The `php-addition-repository/comparison` repository is a read-only copy.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
