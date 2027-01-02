# Get started

PHP Addition Repository, or PAR for short, is a collection of small PHP libraries. Each package is installed and
versioned on its own.

The abbreviation is used in code: package names start with `par/`, such as `par/types`, and namespaces with `Par\`, such
as `Par\Types`.

## Requirements

- PHP 8.3 or a newer 8.x release
- [Composer](https://getcomposer.org)

## Choose a package

| Package | Use it to | Install |
|---|---|---|
| [`par/comparison`](/comparison/) | order and sort values, and determine whether they are equal | `composer require par/comparison` |
| [`par/types`](/types/) | return a value that may be absent, or the reason why something failed | `composer require par/types` |

`par/types` uses `par/comparison` for equality, so Composer installs that package with it.

[`par/collections`](/collections/), with mutable and immutable lists, sets and maps, is not released yet. Neither is
[`par/stream`](/stream/), with lazy steps over arrays, collections and generators.

## A first example

<<< @/examples/getting-started.php#example

The text after `// =>` in the examples is the output of that line.

## Versions

The packages follow [Semantic Versioning](https://semver.org). They are still at `0.x`, so a new minor version, such as
`0.2.0`, may contain incompatible changes. Composer's default constraint, such as `^0.1`, does not install those
automatically.

The documentation shows per feature since which version you can use it. Features labelled "Unreleased" are finished, but
not in a version that you can install yet.

Changes are listed per package:

- [Changelog of `par/comparison`](https://github.com/php-addition-repository/main/blob/main/packages/comparison/CHANGELOG.md)
- [Changelog of `par/types`](https://github.com/php-addition-repository/main/blob/main/packages/types/CHANGELOG.md)
- [Changelog of `par/collections`](https://github.com/php-addition-repository/main/blob/main/packages/collections/CHANGELOG.md)
- [Changelog of `par/stream`](https://github.com/php-addition-repository/main/blob/main/packages/stream/CHANGELOG.md)

## Questions and problems

Open an [issue on GitHub](https://github.com/php-addition-repository/main/issues). All packages are developed in that one
repository.
