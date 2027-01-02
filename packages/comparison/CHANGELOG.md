# Changelog

All notable changes to `par/comparison` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2027-01-02

### Added

- `Comparator` contract for an order that is separate from the values, such as users by name. A comparator can be
  passed to `usort()`, reversed with `reversed()`, combined with `then()`, and applied to a property with `using()`.
- `Comparators` to create comparators without type coercion: `integers()`, `floats()`, `strings()`, `naturalOrder()`,
  `naturalCaseSensitiveOrder()`, `values()`, and `with()` for your own closure.
- `Comparators::nullsFirst()` and `nullsLast()` to sort values that may be `null`.
- `Comparators::comesBefore()`, `comesBeforeOrEquals()`, `comesAfter()` and `comesAfterOrEquals()` to test the order of
  two values.
- `Order::invert()` to swap lesser and greater.
- `Hashable` contract for equable objects that provide a hash, so that they can be found quickly.
- `Values::hash()` to hash a value of any type, so that equal values have the same hash. It throws an
  `UnhashableException` for an `Equable` object that is not `Hashable`.

## [0.1.0] - 2026-12-31

### Added

- `Comparable` contract for objects that can be ordered, with the `Order` enum as its result and `IncomparableException`
  for values that cannot be compared.
- `Equable` contract for objects that define their own equality. It is generic for PHPStan, so an implementation can
  declare which values it can be equal to.
- `Values` helpers that determine equality between values of any type: `equals()`, `equalsAnyIn()`, `equalsAnyOf()`,
  `equalsNoneIn()` and `equalsNoneOf()`. PHPStan narrows the type of the first value after a match.

[Unreleased]: https://github.com/php-addition-repository/main/compare/comparison/v0.2.0...main
[0.2.0]: https://github.com/php-addition-repository/main/tree/comparison/v0.2.0/packages/comparison
[0.1.0]: https://github.com/php-addition-repository/main/tree/comparison/v0.1.0/packages/comparison
