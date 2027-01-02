# `par/time`

Dates without a time or timezone for PHP, such as a date of birth or a due date, in the style of `java.time`. The current
date comes from a [PSR-20](https://www.php-fig.org/psr/psr-20/) clock, so you can stop the time in a test.

**[Read the documentation](https://php-addition-repository.github.io/main/time/)**

## Installation

```sh
composer require par/time
```

This requires PHP 8.3 or a newer 8.x release. It also installs
[`par/comparison`](https://github.com/php-addition-repository/comparison), for equality and ordering, and
[`psr/clock`](https://packagist.org/packages/psr/clock), the interface of a clock.

To ask for the current date, you also need a clock, such as the ones in
[`symfony/clock`](https://packagist.org/packages/symfony/clock).

## Example

```php
use Par\Time\LocalDate;
use Par\Time\Month;

$date = LocalDate::of(2027, Month::JANUARY, 31);

$date->plusMonths(1)->toString();                 // '2027-02-28'
$date->daysUntil(LocalDate::parse('2027-02-03')); // 3
$date->getDayOfWeek();                            // DayOfWeek::SUNDAY
```

## Learn more

- [Dates](https://php-addition-repository.github.io/main/time/dates)
- [Months, years and weekdays](https://php-addition-repository.github.io/main/time/months-and-years)
- [Today and clocks](https://php-addition-repository.github.io/main/time/clocks)
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
