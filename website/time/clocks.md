# Today and clocks {since=unreleased}

The current date depends on a clock. Every type in this package has a method `now($clock)`, and the clock is required. Your
code then shows where the time comes from, and a test can decide what day it is.

## Using a clock {since=unreleased}

Any clock that implements `Psr\Clock\ClockInterface` from [PSR-20](https://www.php-fig.org/psr/psr-20/) works. Let your class
ask for one:

<<< @/examples/time/clocks.php#implement

This package has no clock of its own. [`symfony/clock`](https://symfony.com/doc/current/components/clock.html) has a
`NativeClock` for your application and a `MockClock` for tests:

```sh
composer require symfony/clock
```

## Testing {since=unreleased}

A `MockClock` stands still until you move it:

<<< @/examples/time/clocks.php#test

## Timezones {since=unreleased}

The timezone of the clock decides which day it is:

<<< @/examples/time/clocks.php#timezone
