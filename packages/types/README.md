# `par/types`

Generic value types for PHP 8.3 and newer 8.x releases.

## Installation

```sh
composer require par/types
```

This also installs [`par/comparison`](https://github.com/php-addition-repository/comparison), which `Optional` uses for
equality.

## Optional

An `Optional` holds a value that may be absent. Use it as a return type to make "no result" explicit:

```php
use Par\Types\Optional;

/**
 * @param array<string, User> $users
 *
 * @return Optional<User>
 */
function findUser(array $users, string $email): Optional
{
    return Optional::fromNullable($users[$email] ?? null);
}

$user = findUser($users, 'user@example.com');

if ($user->isPresent()) {
    echo $user->get()->name;
}
```

### Creating an optional

```php
Optional::empty();                    // empty
Optional::fromNullable('value');      // contains 'value'
Optional::fromNullable(null);         // empty
Optional::fromCurrent(['a', 'b']);    // contains 'a'
Optional::fromCurrent([]);            // empty
```

`null` always means empty. All other values are present, including `false`, `0`, `''` and `[]`.

`Optional::fromCurrent()` accepts any iterable and uses its current item:

- For an array this is the item at its internal pointer, and for an iterator the item at its position. That is the first
  item, unless you moved the array or iterator before.
- The iterable is not moved. A generator that has not started yet runs to its first `yield`.
- An `IteratorAggregate`, such as a collection, is asked for its iterator, which is rewound to the first item.
- The optional is empty when there is no current item, or when that item is `null`.

### Reading the value

`isPresent()` and `isEmpty()` tell whether there is a value, and `get()` returns it. Calling `get()` on an empty optional
throws `Par\Types\Exception\NoSuchElementException`.

### Equality

`Optional` implements `Equable`. Two optionals are equal when both are empty, or when both contain a value and
`Par\Comparison\Values::equals()` considers those values equal:

```php
Optional::fromNullable(1)->equals(Optional::fromNullable(1));      // true
Optional::fromNullable(1)->equals(Optional::fromNullable('1'));    // false
Optional::empty()->equals(Optional::fromNullable(null));           // true
Optional::empty()->equals(null);                                   // false
```

An optional never equals `null` or an `Equable` of another type, even when it contains an equal value.

### Static analysis

`Optional` is generic for PHPStan. `Optional::fromNullable()` removes `null` from the type, so a `?string` becomes an
`Optional<string>` and `get()` returns a `string`. An `Optional<string>` is accepted where an `Optional<int|string>` is
expected, and `Optional::empty()` is accepted for every `Optional`.

## License

This package is licensed under the MIT License. See [LICENSE](LICENSE).
