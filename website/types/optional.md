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
- `orElseThrow()` still throws the exception of the caller.
- The exception does not count for [equality](#equality).

## Transforming the value

<<< @/examples/types/optional.php#transform

- `map()` returns an optional with the result of the callback. It is empty when the callback returns `null`.
- `filter()` keeps the value when the callback returns `true`, and otherwise returns an empty optional.

On an empty optional, both return an empty optional without calling the callback.

### The exception of the result

Both methods return a new optional, which does not keep an [exception that you chose](#choosing-the-exception). Use the
second argument, `$exceptionSupplier`, to change that. Like `withDefaultException()`, it is not in version 0.1.0.

| Value | `get()` on an empty result throws |
|---|---|
| `false` (default) | `NoSuchElementException` |
| `true` | the exception of the original optional |
| a callback | the exception that the callback returns |

<<< @/examples/types/optional.php#transform-exception

With `true`, the exception is also thrown when there was a user, but the step made the optional empty. Choose another
exception when that would be misleading. In a chain, each step decides for its own result.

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

## Serialization

An optional cannot be serialized, because it holds a callback for its exception and PHP cannot serialize closures.
`serialize()` and `unserialize()` throw a `LogicException`, also for an object that contains an optional. Store the value
instead, and create the optional again when you read it:

<<< @/examples/types/optional.php#serialization

Version 0.1.0 did not block serialization yet.

## Static analysis

`Optional` is generic for PHPStan:

- `Optional::fromNullable()` removes `null` from the type. A `?string` becomes an `Optional<string>`, and `get()` returns
  a `string`.
- An `Optional<string>` is accepted where an `Optional<int|string>` is expected.
- `Optional::empty()` is accepted for every `Optional`.
