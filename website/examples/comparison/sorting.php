<?php

declare(strict_types=1);

// #region usort
use Par\Comparison\Comparators;

final readonly class Member
{
    public function __construct(public string $name, public int $age)
    {
    }
}

$members = [new Member('Grace', 45), new Member('Ada', 36), new Member('Alan', 45)];

$byAge = Comparators::integers()->using(fn (Member $member): int => $member->age);
$byName = Comparators::strings()->using(fn (Member $member): string => $member->name);

usort($members, $byName);

echo implode(', ', array_column($members, 'name'));  // => Ada, Alan, Grace
// #endregion usort

echo PHP_EOL;

// #region combine
$oldestFirst = $byAge->reversed()->then($byName);

usort($members, $oldestFirst);

echo implode(', ', array_column($members, 'name'));  // => Alan, Grace, Ada
// #endregion combine

echo PHP_EOL;

// #region text
$files = ['img10', 'IMG1', 'img2'];

usort($files, Comparators::strings());
echo implode(', ', $files), PHP_EOL;  // => IMG1, img10, img2

usort($files, Comparators::naturalOrder());
echo implode(', ', $files), PHP_EOL;  // => IMG1, img2, img10
// #endregion text

// #region nulls
$nullsLast = Comparators::nullsLast(Comparators::integers());
$scores = [8, null, 10, 6];

usort($scores, $nullsLast);
echo json_encode($scores), PHP_EOL;  // => [6,8,10,null]
// #endregion nulls

// #region nulls-reversed
usort($scores, $nullsLast->reversed());
echo json_encode($scores), PHP_EOL;  // => [null,10,8,6]

usort($scores, Comparators::nullsLast(Comparators::integers()->reversed()));
echo json_encode($scores), PHP_EOL;  // => [10,8,6,null]
// #endregion nulls-reversed

// #region with
$byLength = Comparators::with(fn (string $a, string $b): int => strlen($a) - strlen($b));

var_dump($byLength->compare('pear', 'banana'));  // => enum(Par\Comparison\Order::Lesser)
// #endregion with

// #region position
$deadline = new DateTimeImmutable('2027-01-31');

var_dump(Comparators::comesBefore(new DateTimeImmutable('2027-01-15'), $deadline));  // => bool(true)
var_dump(Comparators::comesAfterOrEquals(3, 3));                                     // => bool(true)
var_dump(Comparators::comesAfter('Ada', 'Grace', Comparators::strings()));           // => bool(false)
// #endregion position

// #region incomparable
use Par\Comparison\Exception\IncomparableException;

try {
    Comparators::values()->compare(10, '9');
} catch (IncomparableException $exception) {
    echo $exception->getMessage();  // => Unable to compare "int" and "string"
}
// #endregion incomparable
