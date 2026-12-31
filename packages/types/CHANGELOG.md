# Changelog

All notable changes to `par/types` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Generic `Optional` type for values that may be absent, created with `empty()`, `fromNullable()` or `fromCurrent()`.
- `Optional` methods to read a value: `isPresent()`, `isEmpty()` and `get()`, which throws `NoSuchElementException` when
  the optional is empty.
- `Optional` methods to transform a value or run a callback: `map()`, `filter()`, `ifPresent()` and `ifPresentOrElse()`.
- `Optional` fallbacks for an absent value: `orElse()`, `orElseGet()` and `orElseThrow()`.
- Equality between optionals through the `Equable` contract of `par/comparison`.

[Unreleased]: https://github.com/php-addition-repository/main/commits/main/packages/types
