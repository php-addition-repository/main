<?php

declare(strict_types=1);

// #region year-month
use Par\Time\Month;
use Par\Time\YearMonth;

$month = YearMonth::of(2028, Month::FEBRUARY);

echo $month, "\n";                   // => 2028-02
echo $month->lengthOfMonth(), "\n";  // => 29
echo $month->atDay(1), "\n";         // => 2028-02-01
echo $month->atEndOfMonth(), "\n";   // => 2028-02-29
echo $month->minusMonths(2), "\n";   // => 2027-12
// #endregion year-month

// #region year
use Par\Time\Year;

$year = Year::of(2028);

var_dump($year->isLeap());                   // => bool(true)
echo $year->length(), "\n";                  // => 366
echo $year->atMonth(Month::FEBRUARY), "\n";  // => 2028-02
echo $year->plusYears(1)->toInt(), "\n";     // => 2029
// #endregion year

// #region enums
use Par\Time\DayOfWeek;

echo Month::from(12)->name, "\n";              // => DECEMBER
echo Month::DECEMBER->plus(1)->name, "\n";     // => JANUARY
echo DayOfWeek::MONDAY->minus(1)->name, "\n";  // => SUNDAY
echo DayOfWeek::SUNDAY->value, "\n";           // => 7
// #endregion enums
