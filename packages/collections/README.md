# `par/collections`

Mutable and immutable lists, sets and maps, and queues, for PHP that find their elements by value, in the style of Java's
collections.

**[Read the documentation](https://php-addition-repository.github.io/main/collections/)**

## Installation

```sh
composer require par/collections
```

This requires PHP 8.3 or a newer 8.x release, and version 2 of the [`ds` extension](https://github.com/php-ds/ext-ds).
Where you cannot install the extension, add its polyfill. It is much slower for sets and maps with more than a few
hundred elements, and for some operations on large lists:

```sh
composer require par/collections php-ds/php-ds --ignore-platform-req=ext-ds
```

Only this command needs the option, because Composer does not yet see that the polyfill replaces the extension.

## Example

```php
use Par\Collections\ArrayList;
use Par\Collections\HashMap;
use Par\Collections\HashSet;

$names = ArrayList::of('Ada', 'Grace');
$names->add('Linus');
$names->contains('Grace');         // true

$fixed = $names->toImmutable();
$more = $fixed->with('Margaret');  // a new list

count($fixed);                     // 3
count($more);                      // 4

$tags = HashSet::of('php', 'web');
$tags->add('php');                 // false, it is already there

$meetings = HashMap::of(new DateTimeImmutable('2027-01-04'), 'Planning');
$meetings->get(new DateTimeImmutable('2027-01-04'));  // 'Planning'
```

## Learn more

- [Mutable or immutable?](https://php-addition-repository.github.io/main/collections/mutability)
- [Sequences](https://php-addition-repository.github.io/main/collections/sequences) with `ArrayList` and
  `ImmutableArrayList`
- [Sets](https://php-addition-repository.github.io/main/collections/sets) with `HashSet` and `ImmutableHashSet`
- [Maps](https://php-addition-repository.github.io/main/collections/maps) with `HashMap` and `ImmutableHashMap`
- [Sorted sets and maps](https://php-addition-repository.github.io/main/collections/sorted) with `ArraySortedSet`,
  `ArraySortedMap` and their immutable versions
- [Queues](https://php-addition-repository.github.io/main/collections/queues) with `ArrayDeque` and `PriorityQueue`
- [Streams](https://php-addition-repository.github.io/main/collections/streams) to filter, map and sort in steps
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
