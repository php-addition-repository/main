<?php

declare(strict_types=1);

// #region create
use Par\Collections\Entry;
use Par\Collections\HashMap;
use Par\Collections\ImmutableHashMap;

$stock = HashMap::of('apple', 3, 'pear', 0);
$ports = ImmutableHashMap::from(['http' => 80, 'https' => 443]);
$codes = HashMap::ofEntries(new Entry('1', 'text'), new Entry(1, 'number'));

var_dump($codes->get('1'));  // => string(4) "text"
// #endregion create

// #region duplicate
use Par\Collections\Exception\DuplicateKeyException;

try {
    HashMap::of('apple', 3, 'apple', 5);
} catch (DuplicateKeyException $exception) {
    echo $exception->getMessage(), "\n";  // => Key "apple" is given more than once
}
// #endregion duplicate

// #region array-keys
$converted = HashMap::from(['1' => 'text']);

var_dump($converted->containsKey('1'));  // => bool(false)
var_dump($converted->containsKey(1));    // => bool(true)
// #endregion array-keys

// #region read
use Par\Collections\Exception\KeyNotFoundException;

var_dump($stock->get('apple'));               // => int(3)
var_dump($stock->getOrDefault('plum', 0));    // => int(0)

try {
    $stock->get('plum');
} catch (KeyNotFoundException $exception) {
    echo $exception->getMessage(), "\n";      // => Key "plum" does not exist in the map
}

foreach ($ports as $name => $port) {
    echo "$name: $port", "\n";
}
// => http: 80
// => https: 443
// #endregion read

// #region objects
$meetings = HashMap::of(new DateTimeImmutable('2027-01-04'), 'Planning');

echo $meetings->get(new DateTimeImmutable('2027-01-04')), "\n";  // => Planning
// #endregion objects

// #region views
echo implode(', ', $ports->keySet()->toArray()), "\n";  // => http, https
echo implode(', ', $ports->values()->toArray()), "\n";  // => 80, 443
echo $ports->entries()->getLast()->key, "\n";           // => https
// #endregion views

// #region change
$stock->put('apple', 5);

var_dump($stock->putIfAbsent('apple', 9));  // => bool(false)
var_dump($stock->remove('pear'));           // => bool(true)
var_dump($stock->get('apple'));             // => int(5)
// #endregion change

// #region compute
$lengths = HashMap::of('php', 3);
$length = $lengths->computeIfAbsent('java', strlen(...));

var_dump($length);                // => int(4)
var_dump($lengths->get('java'));  // => int(4)
// #endregion compute

// #region copy
$more = $ports->with('ssh', 22)->without('http');

echo implode(', ', $more->keySet()->toArray()), "\n";   // => https, ssh
echo implode(', ', $ports->keySet()->toArray()), "\n";  // => http, https
// #endregion copy

// #region equality
var_dump(HashMap::of('https', 443, 'http', 80)->equals($ports));  // => bool(true)
var_dump(HashMap::of('http', 8080)->equals($ports));              // => bool(false)
// #endregion equality
