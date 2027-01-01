# `par/types`

Generic value types for PHP 8.3 and newer 8.x releases.

This package is developed in [`php-addition-repository/main`](https://github.com/php-addition-repository/main), where
issues and pull requests are welcome. The `php-addition-repository/types` repository is a read-only copy.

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

### Transforming the value

```php
$name = findUser($users, 'user@example.com')
    ->filter(fn (User $user): bool => $user->isActive())
    ->map(fn (User $user): ?string => $user->nickname);
```

- `map()` returns an optional with the result of the callback. The optional is empty when the callback returns `null`.
- `filter()` keeps the value when the callback returns `true`, and otherwise returns an empty optional.

On an empty optional both return an empty optional, without calling the callback.

### Running a callback

```php
$user->ifPresent(fn (User $user) => $mailer->welcome($user));

$user->ifPresentOrElse(
    fn (User $user) => $mailer->welcome($user),
    fn () => $logger->warning('User not found'),
);
```

The return values of these callbacks are ignored.

### Falling back when empty

```php
$name->orElse('Anonymous');                                  // a default value
$name->orElseGet(fn (): string => $generator->randomName()); // a default that is only computed when needed
$user->orElseThrow(fn () => new UserNotFound());             // your own exception, only created when needed
```

A fallback is only used when the optional is empty, so never for a present value such as `false` or `''`. `orElse()` and
`orElseGet()` may return `null`, for example to pass the value on to code that expects a nullable type.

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
