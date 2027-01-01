# Optional

An `Optional` holds a value that may be absent. Use it as a return type to make "no result" explicit.

<<< @/examples/types/optional.php#introduction

The examples on this page continue with this class and function.

## Creating an optional

<<< @/examples/types/optional.php#create

`null` always means empty. All other values are present, including `false`, `0`, `''` and `[]`.

### From an iterable

`Optional::fromCurrent()` uses the current item of any iterable. That is the first item, unless you moved the array or
iterator before.

- The iterable is not moved. A generator that has not started yet runs to its first `yield`.
- An `IteratorAggregate`, such as a collection, is asked for its iterator, which is rewound to the first item.
- The optional is empty when there is no current item, or when that item is `null`.

## Reading the value

<<< @/examples/types/optional.php#read

`get()` throws a `NoSuchElementException` when the optional is empty. Check `isPresent()` first, use a
[fallback](#falling-back-when-empty), or choose the exception yourself.

### Choosing the exception

The code that creates the optional often knows a better exception. Set it with `withDefaultException()`, and every caller
of `get()` benefits. This method is not in version 0.1.0; it comes with the next release.

<<< @/examples/types/optional.php#default-exception

- It returns a new optional. The original does not change.
- The callback only runs when `get()` throws the exception.
- The results of `map()` and `filter()` keep the exception. `get()` therefore also throws it when a user was found, but a
  later step made the optional empty.
- `orElseThrow()` still throws the exception of the caller.
- The exception does not count for [equality](#equality).
- PHP cannot serialize closures, so an optional with its own exception cannot be serialized.

## Transforming the value

<<< @/examples/types/optional.php#transform

- `map()` returns an optional with the result of the callback. It is empty when the callback returns `null`.
- `filter()` keeps the value when the callback returns `true`, and otherwise returns an empty optional.

On an empty optional, both return an empty optional without calling the callback.

## Running a callback

<<< @/examples/types/optional.php#callback

The return values of these callbacks are ignored.

## Falling back when empty

<<< @/examples/types/optional.php#fallback

| Method | When the optional is empty |
|---|---|
| `orElse($default)` | returns the default |
| `orElseGet($supplier)` | calls the supplier and returns its result |
| `orElseThrow($supplier)` | calls the supplier and throws the exception it returns |

A fallback is never used for a present value, not even for `false` or `''`. `orElse()` and `orElseGet()` may return
`null`, for example to pass the value on to code that expects a nullable type.

## Equality

`Optional` implements [`Equable`](/comparison/equality). Two optionals are equal when both are empty, or when
[`Values::equals()`](/comparison/values) considers their values equal.

<<< @/examples/types/optional.php#equality

An optional never equals `null` or an `Equable` of another type, even when it contains an equal value.

## Static analysis

`Optional` is generic for PHPStan:

- `Optional::fromNullable()` removes `null` from the type. A `?string` becomes an `Optional<string>`, and `get()` returns
  a `string`.
- An `Optional<string>` is accepted where an `Optional<int|string>` is expected.
- `Optional::empty()` is accepted for every `Optional`.
