# Changelog

All notable changes to `par/collections` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `Collection` and `Sequence` contracts to read elements, which are compared by value with `par/comparison`.
- `MutableCollection` and `MutableSequence` contracts for collections that can change, and `ImmutableCollection` and
  `ImmutableSequence` for collections that return a changed copy instead.
- `ArrayList` and `ImmutableArrayList`, created with `of()` or `from()`, and converted with `toImmutable()` and
  `toMutable()`.
- `IndexOutOfBoundsException` and `EmptyCollectionException`, which extend PHP's `OutOfBoundsException`.

[Unreleased]: https://github.com/php-addition-repository/main/commits/main/packages/collections
