# PHP Addition Repository

PHP Addition Repository (PAR) offers small, independent PHP libraries for everyday logic. This
repository contains the source of all packages and of their documentation.

**[Read the documentation](https://php-addition-repository.github.io/main/)**

## Packages

| Package                                             | Use it to                                                             | Install                            |
|-----------------------------------------------------|-----------------------------------------------------------------------|------------------------------------|
| [`par/comparison`](packages/comparison/README.md)   | compare objects by value, and order and sort values of any type       | `composer require par/comparison`  |
| [`par/types`](packages/types/README.md)             | return a value that may be absent, or an error                        | `composer require par/types`       |
| [`par/collections`](packages/collections/README.md) | keep elements in lists, sets, maps and queues that find them by value | `composer require par/collections` |
| [`par/stream`](packages/stream/README.md)           | filter, map and sort arrays, collections and generators in lazy steps | `composer require par/stream`      |

[`par/time`](packages/time/README.md), with dates that have no time or timezone, is not released yet.

The packages require PHP 8.3 or a newer 8.x release. Each one has its own version and changelog:
[`par/comparison`](packages/comparison/CHANGELOG.md), [`par/types`](packages/types/CHANGELOG.md),
[`par/collections`](packages/collections/CHANGELOG.md), [`par/stream`](packages/stream/CHANGELOG.md).

## Contributing

Questions, bug reports and ideas are welcome as [issues](https://github.com/php-addition-repository/main/issues). See
[Contributing](CONTRIBUTING.md) for how to work on the code.

## License

The packages are licensed under the MIT License. See [LICENSE](LICENSE).
