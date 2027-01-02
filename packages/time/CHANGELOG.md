# Changelog

All notable changes to `par/time` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `LocalDate`, a date without a time or timezone, and `YearMonth` and `Year`. They are immutable, can be compared, hashed,
  and converted to and from ISO 8601 text.
- The enums `Month` and `DayOfWeek`.
- `now()` on each of these types, which takes the time from a PSR-20 clock.
- `InvalidDateException`, which extends PHP's `InvalidArgumentException` and is thrown for a date that does not exist.

[Unreleased]: https://github.com/php-addition-repository/main/commits/main/packages/time
