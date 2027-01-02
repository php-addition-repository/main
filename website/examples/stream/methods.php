<?php

declare(strict_types=1);

// #region introduction
use Par\Comparison\Comparators;
use Par\Stream\Stream;

$names = Stream::of('Linus', 'Ada', 'Grace', 'Alan')
    ->filter(fn (string $name): bool => str_starts_with($name, 'A'))
    ->sorted(Comparators::strings())
    ->map(strtoupper(...));

echo implode(', ', $names->toArray()), "\n";  // => ADA, ALAN
// #endregion introduction

// #region create
$weekdays = Stream::from(['mon' => 'Monday', 'tue' => 'Tuesday']);
$weekend = Stream::of('Saturday', 'Sunday');

echo implode(', ', Stream::concat($weekdays, $weekend)->toArray()), "\n";
// => Monday, Tuesday, Saturday, Sunday
// #endregion create

// #region choose
$scores = [3, 8, 8, 5, 9];

$isLow = fn (int $score): bool => $score < 8;

echo implode(', ', Stream::from($scores)->filter($isLow)->toArray()), "\n";
// => 3, 5
echo implode(', ', Stream::from($scores)->skip(1)->limit(2)->toArray()), "\n";
// => 8, 8
echo implode(', ', Stream::from($scores)->takeWhile($isLow)->toArray()), "\n";
// => 3
echo implode(', ', Stream::from($scores)->dropWhile($isLow)->toArray()), "\n";
// => 8, 8, 5, 9
echo implode(', ', Stream::from($scores)->distinct()->toArray()), "\n";
// => 3, 8, 5, 9
// #endregion choose

// #region change
$lines = ['one two', 'three'];

$lengths = Stream::from($lines)->map(strlen(...));
$words = Stream::from($lines)->flatMap(fn (string $line): array => explode(' ', $line));

echo implode(', ', $lengths->toArray()), "\n";  // => 7, 5
echo implode(', ', $words->toArray()), "\n";    // => one, two, three
// #endregion change

// #region sort
$byLength = Comparators::integers()->using(strlen(...));

$sorted = Stream::of('three', 'one', 'four', 'two')->sorted($byLength);

echo implode(', ', $sorted->toArray()), "\n";
// => one, two, four, three
// #endregion sort

// #region elements
foreach (Stream::of('a', 'b')->map(strtoupper(...)) as $index => $letter) {
    echo "$index: $letter\n";
}
// => 0: A
// => 1: B
// #endregion elements

// #region find
$cities = ['Utrecht', 'Ede', 'Amsterdam'];

var_dump(Stream::from($cities)->findFirst()->get());           // => string(7) "Utrecht"
var_dump(Stream::from($cities)->min($byLength)->get());        // => string(3) "Ede"
var_dump(Stream::from($cities)->max($byLength)->get());        // => string(9) "Amsterdam"
var_dump(Stream::empty()->findFirst()->orElse('no cities'));  // => string(9) "no cities"
// #endregion find

// #region check
$isLong = fn (string $city): bool => strlen($city) > 5;

var_dump(Stream::from($cities)->anyMatch($isLong));   // => bool(true)
var_dump(Stream::from($cities)->allMatch($isLong));   // => bool(false)
var_dump(Stream::from($cities)->noneMatch($isLong));  // => bool(false)
// #endregion check

// #region combine
$total = Stream::from($scores)->reduce(0, fn (int $sum, int $score): int => $sum + $score);

var_dump($total);                          // => int(33)
var_dump(Stream::from($scores)->count());  // => int(5)
// #endregion combine
