# `par/types`

Generic value types for PHP. The package contains `Optional`, which holds a value that may be absent and spares you
repeated `null` checks, and `Result`, which holds either a result or the error that explains why there is none.

**[Read the documentation](https://php-addition-repository.github.io/main/types/)**

## Installation

```sh
composer require par/types
```

This requires PHP 8.3 or a newer 8.x release. It also installs
[`par/comparison`](https://github.com/php-addition-repository/comparison), which both types use for equality.

## Example

```php
use Par\Types\Optional;

/**
 * @param array<string, string> $nicknames
 *
 * @return Optional<string>
 */
function findNickname(array $nicknames, string $email): Optional
{
    return Optional::fromNullable($nicknames[$email] ?? null);
}

$nicknames = ['ada@example.com' => 'countess'];

findNickname($nicknames, 'ada@example.com')->map(ucfirst(...))->orElse('Guest'); // 'Countess'
findNickname($nicknames, 'bob@example.com')->map(ucfirst(...))->orElse('Guest'); // 'Guest'
```

## Learn more

- [Why use Optional?](https://php-addition-repository.github.io/main/types/why-optional)
- [All methods of `Optional`](https://php-addition-repository.github.io/main/types/optional)
- [Why use Result?](https://php-addition-repository.github.io/main/types/why-result)
- [All methods of `Result`](https://php-addition-repository.github.io/main/types/result)
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome. The `php-addition-repository/types` repository is a read-only copy.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
