# Changelog

All notable changes to `par/collections` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2027-01-02

### Added

- `SortedSet` and `SortedMap` contracts, with mutable and immutable versions, for sets and maps that stay in the order of a
  comparator. They find the nearest element with `lower()`, `floor()`, `ceiling()` and `higher()`, and return ranges.
- `ArraySortedSet`, `ArraySortedMap`, `ImmutableArraySortedSet` and `ImmutableArraySortedMap`, which implement them.

### Changed

- The package requires `par/types`, for the `Optional` that sorted sets and maps return.
- `ImmutableHashMap::hash()` returns another value than before. Do not compare it with a hash that an earlier version
  returned.

## [0.1.0] - 2027-01-02

### Added

- `Collection` and `Sequence` contracts to read elements, which are compared by value with `par/comparison`.
- `MutableCollection` and `MutableSequence` contracts for collections that can change, and `ImmutableCollection` and
  `ImmutableSequence` for collections that return a changed copy instead.
- `ArrayList` and `ImmutableArrayList`, created with `of()` or `from()`, and converted with `toImmutable()` and
  `toMutable()`.
- `Set`, `MutableSet` and `ImmutableSet` contracts for collections in which every element occurs once, with `HashSet` and
  `ImmutableHashSet`. They keep the order in which the elements were added.
- `Map`, `MutableMap` and `ImmutableMap` contracts for values that are found by a key of any type, with `HashMap`,
  `ImmutableHashMap` and `Entry`. They keep the order in which the keys were added.
- `Queue` and `Deque` contracts for collections from which elements are taken one by one, with `ArrayDeque` for a queue or
  stack, and `PriorityQueue`, which gives the smallest element first according to a comparator.
- `stream()` on every collection, which starts a `Stream` of `par/stream` with its elements.
- `IndexOutOfBoundsException`, `EmptyCollectionException` and `KeyNotFoundException`, which extend PHP's
  `OutOfBoundsException`.
- `DuplicateKeyException`, which extends PHP's `InvalidArgumentException`.

[Unreleased]: https://github.com/php-addition-repository/main/compare/collections/v0.2.0...main
[0.2.0]: https://github.com/php-addition-repository/main/tree/collections/v0.2.0/packages/collections
[0.1.0]: https://github.com/php-addition-repository/main/tree/collections/v0.1.0/packages/collections
