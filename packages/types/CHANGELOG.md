# Changelog

All notable changes to `par/types` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.0] - 2027-01-02

### Added

- `Optional::hash()` and `Result::hash()`, through the `Hashable` contract of `par/comparison`.

### Changed

- Requires `par/comparison` 0.2.

## [0.2.0] - 2027-01-02

### Added

- Generic `Result` type for something that can fail, created with `success()`, `failure()`, `catching()` for code that
  throws, or `all()` to combine results.
- `Result` methods to read the outcome: `isSuccess()`, `isFailure()`, `result()` and `error()`. The last two throw
  `NoSuchElementException` when there is no result or error.
- `Result` methods to transform the outcome or run a callback: `map()`, `mapError()`, `flatMap()`, `peekSuccess()`,
  `peekError()` and `match()`.
- `Result` fallbacks on failure: `orElse()`, `orElseGet()` and `orElseThrow()`.
- Equality between results through the `Equable` contract of `par/comparison`.
- `Optional::toResult()` and `Result::toOptional()` to convert between the two types.

## [0.1.0] - 2027-01-01

### Added

- Generic `Optional` type for values that may be absent, created with `empty()`, `fromNullable()` or `fromCurrent()`.
- `Optional` methods to read a value: `isPresent()`, `isEmpty()` and `get()`, which throws `NoSuchElementException` when
  the optional is empty.
- `Optional` methods to transform a value or run a callback: `map()`, `filter()`, `ifPresent()` and `ifPresentOrElse()`.
- `Optional` fallbacks for an absent value: `orElse()`, `orElseGet()` and `orElseThrow()`.
- Equality between optionals through the `Equable` contract of `par/comparison`.

[Unreleased]: https://github.com/php-addition-repository/main/compare/types/v0.3.0...main
[0.3.0]: https://github.com/php-addition-repository/main/tree/types/v0.3.0/packages/types
[0.2.0]: https://github.com/php-addition-repository/main/tree/types/v0.2.0/packages/types
[0.1.0]: https://github.com/php-addition-repository/main/tree/types/v0.1.0/packages/types
