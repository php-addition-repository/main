# `par/stream`

Lazy steps over arrays, collections and generators for PHP, in the style of Java's streams. Elements pass through the steps
one at a time, so a large file or database result does not have to fit in memory.

**[Read the documentation](https://php-addition-repository.github.io/main/stream/)**

## Installation

```sh
composer require par/stream
```

This requires PHP 8.3 or a newer 8.x release. It also installs
[`par/comparison`](https://github.com/php-addition-repository/comparison), for sorting and equality, and
[`par/types`](https://github.com/php-addition-repository/types), for results that may be absent.

## Example

```php
use Par\Comparison\Comparators;
use Par\Stream\Stream;

Stream::of('Linus', 'Ada', 'Grace', 'Alan')
    ->filter(fn (string $name): bool => str_starts_with($name, 'A'))
    ->sorted(Comparators::strings())
    ->map(strtoupper(...))
    ->toArray();  // ['ADA', 'ALAN']
```

## Learn more

- [How streams work](https://php-addition-repository.github.io/main/stream/how-streams-work)
- [All methods of `Stream`](https://php-addition-repository.github.io/main/stream/methods)
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
