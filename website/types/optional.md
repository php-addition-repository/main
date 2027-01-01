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

`get()` throws a `NoSuchElementException` when the optional is empty. Check `isPresent()` first, or use a
[fallback](#falling-back-when-empty).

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

To pass on the reason why there is no value, turn the optional into a [`Result`](./result#from-and-to-an-optional) with
`toResult()`.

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
