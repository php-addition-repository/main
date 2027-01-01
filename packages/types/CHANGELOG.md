# Changelog

All notable changes to `par/types` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `Optional::withDefaultException()` sets the exception that `get()` throws when the optional is empty.
- `Optional::map()` and `Optional::filter()` accept a second argument for the default exception of their result: `false`
  (the default) resets it, `true` keeps it, and a callable sets another one.

### Changed

- **Breaking:** an `Optional` can no longer be serialized or unserialized. Both throw a `LogicException`, also for data
  that was serialized with version 0.1.0. Serialize the value instead, for example with `orElse(null)`.

## [0.1.0] - 2027-01-01

### Added

- Generic `Optional` type for values that may be absent, created with `empty()`, `fromNullable()` or `fromCurrent()`.
- `Optional` methods to read a value: `isPresent()`, `isEmpty()` and `get()`, which throws `NoSuchElementException` when
  the optional is empty.
- `Optional` methods to transform a value or run a callback: `map()`, `filter()`, `ifPresent()` and `ifPresentOrElse()`.
- `Optional` fallbacks for an absent value: `orElse()`, `orElseGet()` and `orElseThrow()`.
- Equality between optionals through the `Equable` contract of `par/comparison`.

[Unreleased]: https://github.com/php-addition-repository/main/compare/types/v0.1.0...main
[0.1.0]: https://github.com/php-addition-repository/main/tree/types/v0.1.0/packages/types
