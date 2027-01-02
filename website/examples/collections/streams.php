<?php

declare(strict_types=1);

// #region steps
use Par\Collections\ArrayList;
use Par\Collections\HashSet;
use Par\Comparison\Comparators;

$names = ArrayList::of('Linus', 'Ada', 'Grace', 'Alan');

$sorted = ArrayList::from($names->stream()
    ->filter(fn (string $name): bool => strlen($name) < 5)
    ->sorted(Comparators::strings()));
$lengths = HashSet::from($names->stream()->map(strlen(...)));

echo implode(', ', $sorted->toArray()), "\n";   // => Ada, Alan
echo implode(', ', $lengths->toArray()), "\n";  // => 5, 3, 4
// #endregion steps

// #region late
$stream = $names->stream();
$names->add('Margaret');

var_dump($stream->count());  // => int(5)
// #endregion late
