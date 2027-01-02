<?php

declare(strict_types=1);

// #region why
use Par\Collections\ArraySortedSet;

$january = new DateTimeImmutable('2027-01-15');
$march = new DateTimeImmutable('2027-03-15');
$april = new DateTimeImmutable('2027-04-15');
$may = new DateTimeImmutable('2027-05-15');

$dates = ArraySortedSet::of($may, $january, $march);
$format = fn (DateTimeImmutable $date): string => $date->format('F');

foreach ($dates as $date) {
    echo $format($date), ' ';
}

echo "\n";                                             // => January March May

echo $format($dates->getFirst()), "\n";                // => January
echo $format($dates->floor($april)->get()), "\n";      // => March

$beforeMay = $dates->subSet($january, $may);
echo implode(', ', $beforeMay->stream()->map($format)->toArray()), "\n"; // => January, March

$dates->add(new DateTimeImmutable('2027-02-15'));
echo $format($dates->toArray()[1]), "\n";              // => February
// #endregion why

// #region create
use Par\Collections\ArraySortedMap;
use Par\Comparison\Comparators;

$ports = ArraySortedSet::of(443, 80, 8080);
$highestFirst = ArraySortedSet::from([443, 80, 8080], Comparators::integers()->reversed());
$names = ArraySortedSet::orderedBy(Comparators::strings());
$names->add('Grace');
$names->add('Ada');

echo implode(', ', $ports->toArray()), "\n";         // => 80, 443, 8080
echo implode(', ', $highestFirst->toArray()), "\n";  // => 8080, 443, 80
echo implode(', ', $names->toArray()), "\n";         // => Ada, Grace
// #endregion create

// #region same
$byLength = Comparators::integers()->using(strlen(...));
$words = ArraySortedSet::from(['three', 'two', 'one', 'two'], $byLength);

echo implode(', ', $words->toArray()), "\n";  // => two, one, three
var_dump($words->contains('six'));            // => bool(false)
// #endregion same

// #region nearest
$sizes = ArraySortedSet::of(10, 20, 30);

echo $sizes->lower(20)->get(), "\n";     // => 10
echo $sizes->floor(20)->get(), "\n";     // => 20
echo $sizes->ceiling(21)->get(), "\n";   // => 30
echo $sizes->higher(30)->orElse(0), "\n"; // => 0
// #endregion nearest

// #region ranges
echo implode(', ', $sizes->headSet(20)->toArray()), "\n";     // => 10
echo implode(', ', $sizes->tailSet(20)->toArray()), "\n";     // => 20, 30
echo implode(', ', $sizes->subSet(10, 30)->toArray()), "\n";  // => 10, 20
echo implode(', ', $sizes->reversed()->toArray()), "\n";      // => 30, 20, 10
// #endregion ranges

// #region map
$discounts = ArraySortedMap::of(100, '10%', 10, '2%', 50, '5%');

echo $discounts->floorEntry(75)->get()->value, "\n";            // => 5%
echo $discounts->getLastEntry()->key, "\n";                     // => 100
echo implode(', ', $discounts->keySet()->toArray()), "\n";      // => 10, 50, 100

$discounts->put(75, '7%');
echo $discounts->floorEntry(75)->get()->value, "\n";            // => 7%
// #endregion map

// #region immutable
use Par\Collections\ImmutableArraySortedSet;

$levels = ImmutableArraySortedSet::of(3, 1);
$more = $levels->with(2);

echo implode(', ', $levels->toArray()), "\n";  // => 1, 3
echo implode(', ', $more->toArray()), "\n";    // => 1, 2, 3
// #endregion immutable

// #region equality
use Par\Collections\HashSet;

$sorted = ArraySortedSet::of(3, 1, 2);

var_dump($sorted->equals(HashSet::of(2, 3, 1)));    // => bool(true)
var_dump($sorted->equals($sorted->reversed()));     // => bool(true)
// #endregion equality
