# Result {since=0.2.0}

A `Result` is the outcome of something that can fail. It is either a success with a result, or a failure with an
error. New to it? Start with [Why use Result?](./why-result)

<<< @/examples/types/result.php#introduction

The error can be any value, such as an enum, an object or an exception. The examples on this page continue with this
function.

## Creating a result {since=0.2.0}

Use `Result::success()` and `Result::failure()`, as above. `Result::success()` without an argument has `null` as its
result, which is useful for an action that returns nothing.

### From code that throws {since=0.2.0}

`Result::catching()` runs a callback and turns one type of exception into a failure:

<<< @/examples/types/result.php#catching

Every exception that is not an instance of the given class is thrown as usual. Choose a specific class, so that mistakes
in your code, such as a `TypeError`, stay visible.

### From other results {since=0.2.0}

`Result::all()` combines results into one with an array of all their results:

<<< @/examples/types/result.php#all

The array keeps the keys. When one of the results is a failure, you get a failure with the first error. When you pass a
generator, each key must be unique, and the generator does not run beyond the first failure.

### From and to an optional {since=0.2.0}

<<< @/examples/types/result.php#optional

`Optional::toResult()` only calls the callback when the optional is empty. `toOptional()` drops the error, and is also
empty when the result is `null`.

## Reading the outcome {since=0.2.0}

<<< @/examples/types/result.php#read

`result()` throws a `NoSuchElementException` on failure, and `error()` does so on success. Check with `isSuccess()` or
`isFailure()` first. PHPStan does not report a missing check, so prefer [`match()`](#handling-both-outcomes) or a
[fallback](#falling-back-on-failure), which cannot go wrong that way.

## Transforming {since=0.2.0}

<<< @/examples/types/result.php#transform

- `map()` changes the result. Unlike an optional, a success can contain `null`.
- `flatMap()` is for a next step that can fail as well. Its callback returns a `Result`.
- `mapError()` changes the error.

The first two return a failure unchanged, and `mapError()` returns a success unchanged, without calling the callback.

## Looking along {since=0.2.0}

<<< @/examples/types/result.php#peek

`peekSuccess()` and `peekError()` run a callback, for example to log an error, and return the same `Result`. The return
value of the callback is ignored.

## Handling both outcomes {since=0.2.0}

<<< @/examples/types/result.php#match

`match()` returns what the callback returns. PHPStan reports an error when a callback does not accept every possible
error.

## Falling back on failure {since=0.2.0}

<<< @/examples/types/result.php#fallback

| Method | On failure |
|---|---|
| `orElse($default)` | returns the default |
| `orElseGet($supplier)` | calls the supplier with the error and returns its result |
| `orElseThrow($supplier)` | calls the supplier with the error and throws the exception it returns |

`orElseThrow()` is the only method that can throw the error itself. When the error is an exception itself, return it from
the callback: `orElseThrow(fn (Throwable $error) => $error)`.

## Equality {since=0.2.0}

`Result` implements [`Equable`](/comparison/equality). Two successes are equal when
[`Values::equals()`](/comparison/values) considers their results equal, and two failures when it considers their errors
equal.

<<< @/examples/types/result.php#equality

Two separate exceptions are never equal, even with the same class and message. Use an enum or an `Equable` object as the
error when you need to compare failures.

## Hash {since=unreleased}

`hash()` makes `Result` [`Hashable`](/comparison/hashing). Equal results have the same hash. When the result or error is
an `Equable` object without a hash, `hash()` throws an `UnhashableException`.

<<< @/examples/types/result.php#hash

## Serialization {since=0.2.0}

A `Result` can be serialized when its result or error can. Be careful with exceptions: their stack trace can contain the
arguments of function calls, and PHP cannot serialize some of those, such as closures. Use an enum or a simple object as the
error when you store a `Result`.
