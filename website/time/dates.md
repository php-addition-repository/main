# Dates {since=unreleased}

A `LocalDate` is a date without a time or timezone. It never changes: every calculation returns a new date.

## Creating a date {since=unreleased}

<<< @/examples/time/dates.php#create

| Method | Creates a date from |
|---|---|
| `of($year, $month, $day)` | numbers. The month can also be a [`Month`](./months-and-years#month-and-dayofweek) |
| `ofYearDay($year, $dayOfYear)` | the number of the day in the year, where 1 January is 1 |
| `parse($text)` | ISO 8601 text, such as `2027-01-31` |
| `fromNative($dateTime)` | a `DateTimeInterface`, as it shows the date in its own timezone |
| `now($clock)` | [a clock](./clocks) |

## Invalid dates {since=unreleased}

A date that does not exist throws an `InvalidDateException`. PHP's own classes would turn 30 February into 2 March.

<<< @/examples/time/dates.php#invalid

Years go from 1 to 9999. A calculation with a result outside that range throws the same exception.

## Reading a date {since=unreleased}

| Method | Returns for 31 January 2027 |
|---|---|
| `getYear()` | `2027` |
| `getMonth()` | `Month::JANUARY` |
| `getDayOfMonth()` | `31` |
| `getDayOfWeek()` | `DayOfWeek::SUNDAY` |
| `getDayOfYear()` | `31` |
| `toYearMonth()` | the [`YearMonth`](./months-and-years#yearmonth) January 2027 |

`daysUntil($other)` returns the number of days to another date. It is negative when the other date is earlier.

## Calculating {since=unreleased}

<<< @/examples/time/dates.php#change

| Method | Effect |
|---|---|
| `plusDays()`, `plusWeeks()`, `plusMonths()`, `plusYears()` | moves the date forward |
| `minusDays()`, `minusWeeks()`, `minusMonths()`, `minusYears()` | moves the date back |
| `withYear()`, `withMonth()` | replaces the year or month |
| `withDayOfMonth()` | replaces the day, and throws an exception when the month does not have it |

When the new month is too short, the result is its last day. 31 January plus one month is 28 February, or 29 February in a
leap year. Two steps of one month can therefore end on another day than one step of two months.

## Comparing {since=unreleased}

<<< @/examples/time/dates.php#compare

`LocalDate` implements [`Comparable`](/comparison/ordering) and [`Hashable`](/comparison/hashing), so it also works in a
[set](/collections/sets) and as the key of a [map](/collections/maps). Use `equals()` instead of `==` to compare two dates.

## Converting {since=unreleased}

<<< @/examples/time/dates.php#convert

`toNative()` needs a timezone, because the day does not start everywhere at the same moment. It returns midnight, or the
first moment after it when the clock skips midnight on that day.
