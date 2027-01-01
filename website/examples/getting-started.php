<?php

declare(strict_types=1);

// #region example
use Par\Comparison\Values;
use Par\Types\Optional;

$name = Optional::fromNullable($_GET['name'] ?? null);

var_dump($name->orElse('Anonymous'));  // => string(9) "Anonymous"
var_dump(Values::equals(1, '1'));      // => bool(false)
// #endregion example
