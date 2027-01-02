# Months, years and weekdays {since=unreleased}

These types are parts of a [date](./dates).

## YearMonth {since=unreleased}

A month of a specific year, such as the month of an invoice or the expiry date of a payment card.

<<< @/examples/time/months-and-years.php#year-month

## Year {since=unreleased}

<<< @/examples/time/months-and-years.php#year

## Shared methods {since=unreleased}

`YearMonth` and `Year` work like [`LocalDate`](./dates):

- They are created with `of()`, `parse()`, `fromNative()` and `now()`, and throw an `InvalidDateException` for a value that
  does not exist.
- They have `isBefore()`, `isAfter()`, `compare()` and `equals()`.
- Their text is in the format of ISO 8601: `2027-01` and `2027`.

## Month and DayOfWeek {since=unreleased}

Both are enums. `Month` goes from 1 (January) to 12 (December), and `DayOfWeek` from 1 (Monday) to 7 (Sunday).

<<< @/examples/time/months-and-years.php#enums

After December comes January, and after Sunday comes Monday. `Month::length($leapYear)` returns the number of days in a
month. Both enums also have `fromNative()` and `now()`.
