# `par/collections`

Mutable and immutable lists for PHP that find their elements by value, in the style of Java's collections.

**[Read the documentation](https://php-addition-repository.github.io/main/collections/)**

## Installation

```sh
composer require par/collections
```

This requires PHP 8.3 or a newer 8.x release, and version 2 of the [`ds` extension](https://github.com/php-ds/ext-ds).
Where you cannot install the extension, add its polyfill. Some operations are slower with it, such as
removing the first element of a large list:

```sh
composer require par/collections php-ds/php-ds
```

## Example

```php
use Par\Collections\ArrayList;

$names = ArrayList::of('Ada', 'Grace');
$names->add('Linus');
$names->contains('Grace');         // true

$fixed = $names->toImmutable();
$more = $fixed->with('Margaret');  // a new list

count($fixed);                     // 3
count($more);                      // 4
```

## Learn more

- [Mutable or immutable?](https://php-addition-repository.github.io/main/collections/mutability)
- [Sequences](https://php-addition-repository.github.io/main/collections/sequences) with `ArrayList` and
  `ImmutableArrayList`
- [Changelog](CHANGELOG.md)

## Contributing

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
