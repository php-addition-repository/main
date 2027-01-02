# Changelog

All notable changes to `par/stream` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `Stream`, which passes the elements of any iterable through steps one at a time, and only when a result is requested.
  - Created with `of()`, `from()`, `empty()`, `iterate()`, `generate()` and `concat()`.
  - Steps: `filter()`, `map()`, `flatMap()`, `peek()`, `limit()`, `skip()`, `takeWhile()`, `dropWhile()`, `distinct()` and
    `sorted()`.
  - Results: `foreach`, `toArray()`, `reduce()`, `count()`, `findFirst()`, `min()`, `max()`, `anyMatch()`, `allMatch()` and
    `noneMatch()`.
- `StreamAlreadyUsedException`, which extends PHP's `LogicException` and is thrown when a stream is used twice.

[Unreleased]: https://github.com/php-addition-repository/main/commits/main/packages/stream
