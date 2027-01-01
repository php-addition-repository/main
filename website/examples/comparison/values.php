<?php

declare(strict_types=1);

// #region equals
use Par\Comparison\Values;

var_dump(Values::equals(1, 1));                            // => bool(true)
var_dump(Values::equals(1, '1'));                          // => bool(false)
var_dump(Values::equals(['a'], ['a']));                    // => bool(true)
var_dump(Values::equals(new stdClass(), new stdClass()));  // => bool(false)
// #endregion equals

// #region several
$status = 'draft';

var_dump(Values::equalsAnyOf($status, 'draft', 'review'));        // => bool(true)
var_dump(Values::equalsNoneOf($status, 'published'));             // => bool(true)
var_dump(Values::equalsAnyIn($status, ['review', 'published']));  // => bool(false)
var_dump(Values::equalsNoneIn($status, []));                      // => bool(true)
// #endregion several

// #region dates
$utc = new DateTimeImmutable('2027-01-01 12:00', new DateTimeZone('UTC'));
$amsterdam = $utc->setTimezone(new DateTimeZone('Europe/Amsterdam'));

var_dump(Values::equals($utc, new DateTimeImmutable('2027-01-01 12:00 UTC')));  // => bool(true)
var_dump(Values::equals($utc, $amsterdam));                                     // => bool(false)
var_dump($utc == $amsterdam);                                                   // => bool(true)
// #endregion dates
