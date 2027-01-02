<?php

declare(strict_types=1);

// #region introduction
use Par\Time\LocalDate;
use Par\Time\Month;

$invoiceDate = LocalDate::of(2027, Month::JANUARY, 31);
$dueDate = $invoiceDate->plusMonths(1);

echo $dueDate, "\n";                           // => 2027-02-28
echo $invoiceDate->daysUntil($dueDate), "\n";  // => 28
echo $dueDate->getDayOfWeek()->name, "\n";     // => SUNDAY
// #endregion introduction

// #region native
$overflow = (new DateTimeImmutable('2027-01-31'))->modify('+1 month');

echo $overflow->format('Y-m-d'), "\n";  // => 2027-03-03
// #endregion native

// #region create
$date = LocalDate::of(2027, 1, 31);
$parsed = LocalDate::parse('2027-01-31');
$fromYearDay = LocalDate::ofYearDay(2027, 31);
$converted = LocalDate::fromNative(new DateTimeImmutable('2027-01-31 15:30'));

echo implode(', ', [$date, $parsed, $fromYearDay, $converted]), "\n";
// => 2027-01-31, 2027-01-31, 2027-01-31, 2027-01-31
// #endregion create

// #region invalid
use Par\Time\Exception\InvalidDateException;

try {
    LocalDate::parse('2027-02-30');
} catch (InvalidDateException $exception) {
    echo $exception->getMessage(), "\n";  // => Day 30 does not exist in 2027-02
}
// #endregion invalid

// #region change
echo $date->plusDays(1), "\n";        // => 2027-02-01
echo $date->minusWeeks(2), "\n";      // => 2027-01-17
echo $date->withDayOfMonth(1), "\n";  // => 2027-01-01
echo $date, "\n";                     // => 2027-01-31
// #endregion change

// #region compare
use Par\Comparison\Comparators;
use Par\Stream\Stream;

$deadline = LocalDate::of(2027, 2, 1);

var_dump($date->isBefore($deadline));  // => bool(true)

$sorted = Stream::of($deadline, $date)->sorted(Comparators::values());

echo implode(', ', $sorted->toArray()), "\n";  // => 2027-01-31, 2027-02-01
// #endregion compare

// #region convert
$start = $date->toNative(new DateTimeZone('Europe/Amsterdam'));

echo $start->format(DATE_ATOM), "\n";      // => 2027-01-31T00:00:00+01:00
echo json_encode(['due' => $date]), "\n";  // => {"due":"2027-01-31"}
// #endregion convert
