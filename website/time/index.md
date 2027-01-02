# par/time

A `LocalDate` is a date without a time or timezone, such as a date of birth or a due date. The package also has types for a
month, a year and a day of the week.

::: warning Not released yet
This package cannot be installed yet.
:::

<<< @/examples/time/dates.php#introduction

## Why not DateTimeImmutable?

`DateTimeImmutable` is a moment: a date, a time and a timezone together. It is the right type for the moment of a payment.
For a date alone, the other two get in the way:

- Two objects for the same date are only equal when their times are too.
- Converting to another timezone can change the date.
- Adding a month to the last day of a month can skip a month:

<<< @/examples/time/dates.php#native

Use `LocalDate` for a date and `DateTimeImmutable` for a moment. You can [convert](./dates#converting) between them.

## Installation

```sh
composer require par/time
```

This also installs [`par/comparison`](/comparison/), for equality and ordering, and `psr/clock`, the interface of a clock.
To ask for the current date, you also need [a clock](./clocks).

## What is in the package

| Type | Purpose |
|---|---|
| [`LocalDate`](./dates) <Since page="time/dates" /> | A date, such as 31 January 2027 |
| [`YearMonth`](./months-and-years#yearmonth) <Since page="time/months-and-years" /> | A month of a year, such as January 2027 |
| [`Year`](./months-and-years#year) <Since page="time/months-and-years" /> | A year |
| [`Month`](./months-and-years#month-and-dayofweek) <Since page="time/months-and-years" /> | A month, from January to December |
| [`DayOfWeek`](./months-and-years#month-and-dayofweek) <Since page="time/months-and-years" /> | A day, from Monday to Sunday |
| [`InvalidDateException`](./dates#invalid-dates) <Since page="time/dates" /> | Thrown for a date that does not exist |

The types are in the `Par\Time` namespace, and the exception is in `Par\Time\Exception`.
