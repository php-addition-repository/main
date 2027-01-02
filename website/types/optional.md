# Optional {since=0.1.0}

An `Optional` holds a value that may be absent. Use it as a return type to make "no result" explicit.

<<< @/examples/types/optional.php#introduction

The examples on this page continue with this class and function.

## Creating an optional {since=0.1.0}

<<< @/examples/types/optional.php#create

`null` always means empty. All other values are present, including `false`, `0`, `''` and `[]`.

### From an iterable {since=0.1.0}

`Optional::fromCurrent()` uses the current item of any iterable. That is the first item, unless you moved the array or
iterator before.

- The iterable is not moved. A generator that has not started yet runs to its first `yield`.
- An `IteratorAggregate`, such as a collection, is asked for its iterator, which is rewound to the first item.
- The optional is empty when there is no current item, or when that item is `null`.

## Reading the value {since=0.1.0}

<<< @/examples/types/optional.php#read

`get()` throws a `NoSuchElementException` when the optional is empty. Check `isPresent()` first, or use a
[fallback](#falling-back-when-empty).

## Transforming the value {since=0.1.0}

<<< @/examples/types/optional.php#transform

- `map()` returns an optional with the result of the callback. It is empty when the callback returns `null`.
- `filter()` keeps the value when the callback returns `true`, and otherwise returns an empty optional.

On an empty optional, both return an empty optional without calling the callback.

## Running a callback {since=0.1.0}

<<< @/examples/types/optional.php#callback

The return values of these callbacks are ignored.

## Falling back when empty {since=0.1.0}

<<< @/examples/types/optional.php#fallback

| Method | When the optional is empty |
|---|---|
| `orElse($default)` | returns the default |
| `orElseGet($supplier)` | calls the supplier and returns its result |
| `orElseThrow($supplier)` | calls the supplier and throws the exception it returns |

A fallback is never used for a present value, not even for `false` or `''`. `orElse()` and `orElseGet()` may return
`null`, for example to pass the value on to code that expects a nullable type.

### Turning into a result {since=0.2.0}

To pass on the reason why there is no value, turn the optional into a [`Result`](./result#from-and-to-an-optional) with
`toResult()`.

## Equality {since=0.1.0}

`Optional` implements [`Equable`](/comparison/equality). Two optionals are equal when both are empty, or when
[`Values::equals()`](/comparison/values) considers their values equal.

<<< @/examples/types/optional.php#equality

An optional never equals `null` or an `Equable` of another type, even when it contains an equal value.

## Hash {since=unreleased}

`hash()` makes `Optional` [`Hashable`](/comparison/hashing). Equal optionals have the same hash. When the value is an
`Equable` object without a hash, `hash()` throws an `UnhashableException`.

<<< @/examples/types/optional.php#hash

## Static analysis {since=0.1.0}

`Optional` is generic for PHPStan:

- `Optional::fromNullable()` removes `null` from the type. A `?string` becomes an `Optional<string>`, and `get()` returns
  a `string`.
- An `Optional<string>` is accepted where an `Optional<int|string>` is expected.
- `Optional::empty()` is accepted for every `Optional`.
