<?php

declare(strict_types=1);

// #region create
use Par\Collections\HashSet;
use Par\Collections\ImmutableHashSet;

$tags = HashSet::of('php', 'web', 'php');
$ports = ImmutableHashSet::from([443, 80, 443]);

var_dump(count($tags));                       // => int(2)
echo implode(', ', $ports->toArray()), "\n";  // => 443, 80
// #endregion create

// #region find
$dates = HashSet::of(new DateTimeImmutable('2027-01-01'));

var_dump($dates->contains(new DateTimeImmutable('2027-01-01')));  // => bool(true)
var_dump($dates->add(new DateTimeImmutable('2027-01-01')));       // => bool(false)
var_dump($ports->contains('80'));                                 // => bool(false)
// #endregion find

// #region hashable
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

/**
 * @implements Hashable<Seat>
 */
final readonly class Seat implements Hashable
{
    public function __construct(private string $row, private int $number)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->row === $other->row && $this->number === $other->number;
    }

    public function hash(): int|string
    {
        return Values::hash([$this->row, $this->number]);
    }
}

$taken = HashSet::of(new Seat('A', 1), new Seat('A', 2));

var_dump($taken->contains(new Seat('A', 2)));  // => bool(true)
// #endregion hashable

// #region unhashable
try {
    HashSet::of(HashSet::of(1));
} catch (UnhashableException $exception) {
    echo 'A mutable set has no hash', "\n";  // => A mutable set has no hash
}

$groups = HashSet::of(ImmutableHashSet::of(1, 2));
var_dump($groups->contains(ImmutableHashSet::of(2, 1)));  // => bool(true)
// #endregion unhashable

// #region combine
$union = HashSet::of(1, 2, 3);
$union->addAll([3, 4]);
echo implode(', ', $union->toArray()), "\n";  // => 1, 2, 3, 4

$intersection = HashSet::of(1, 2, 3);
$intersection->retainAll([2, 3, 4]);
echo implode(', ', $intersection->toArray()), "\n";  // => 2, 3

$difference = HashSet::of(1, 2, 3);
$difference->removeAll([3, 4]);
echo implode(', ', $difference->toArray()), "\n";  // => 1, 2
// #endregion combine

// #region copy
$open = $ports->with(22)->without(80);

echo implode(', ', $open->toArray()), "\n";   // => 443, 22
echo implode(', ', $ports->toArray()), "\n";  // => 443, 80
// #endregion copy

// #region equality
var_dump(HashSet::of(80, 443)->equals($ports));  // => bool(true)
var_dump(HashSet::of(80)->equals($ports));       // => bool(false)
// #endregion equality
