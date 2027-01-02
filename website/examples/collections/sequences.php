<?php

declare(strict_types=1);

// #region create
use Par\Collections\ArrayList;
use Par\Collections\ImmutableArrayList;

$names = ArrayList::of('Ada', 'Grace');
$scores = ImmutableArrayList::from(['Ada' => 8, 'Grace' => 9]);

var_dump($scores->get(0));  // => int(8)
// #endregion create

// #region read
use Par\Collections\Exception\IndexOutOfBoundsException;

var_dump($names->getFirst());             // => string(3) "Ada"
var_dump($names->reversed()->get(0));     // => string(5) "Grace"
var_dump(count($names->subList(0, 1)));   // => int(1)

try {
    $names->get(2);
} catch (IndexOutOfBoundsException $exception) {
    echo $exception->getMessage(), "\n";  // => Index 2 does not exist in a sequence with 2 element(s)
}
// #endregion read

// #region find
$dates = ArrayList::of(new DateTimeImmutable('2027-01-01'), new DateTimeImmutable('2027-01-02'));

var_dump($dates->contains(new DateTimeImmutable('2027-01-01')));  // => bool(true)
var_dump($dates->indexOf(new DateTimeImmutable('2027-01-02')));   // => int(1)
var_dump($scores->contains('8'));                                 // => bool(false)
var_dump($scores->indexOf(10));                                   // => NULL
// #endregion find

// #region change
use Par\Comparison\Comparators;

$names->add('Linus');
$names->addFirst('Margaret');

var_dump($names->remove('Linus'));  // => bool(true)
var_dump($names->remove('Linus'));  // => bool(false)

$names->sort(Comparators::strings());

echo implode(', ', $names->toArray()), "\n";  // => Ada, Grace, Margaret
// #endregion change

// #region copy
$higher = $scores->with(10)->without(8);

echo implode(', ', $higher->toArray()), "\n";  // => 9, 10
echo implode(', ', $scores->toArray()), "\n";  // => 8, 9
// #endregion copy

// #region equality
var_dump(ArrayList::of(8, 9)->equals($scores));  // => bool(true)
var_dump(ArrayList::of(9, 8)->equals($scores));  // => bool(false)
// #endregion equality
