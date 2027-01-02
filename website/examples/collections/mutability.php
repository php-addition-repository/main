<?php

declare(strict_types=1);

// #region difference
use Par\Collections\ArrayList;
use Par\Collections\ImmutableArrayList;

$mutable = ArrayList::of('Ada');
$mutable->add('Grace');

$immutable = ImmutableArrayList::of('Ada');
$more = $immutable->with('Grace');

var_dump(count($mutable));    // => int(2)
var_dump(count($immutable));  // => int(1)
var_dump(count($more));       // => int(2)
// #endregion difference

// #region convert
$names = ArrayList::of('Ada');
$fixed = $names->toImmutable();
$names->add('Grace');

$copy = $fixed->toMutable();
$copy->add('Linus');

var_dump(count($fixed));  // => int(1)
// #endregion convert
