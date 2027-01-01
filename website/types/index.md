# par/types

Generic value types for PHP:

- [`Optional`](./optional) holds a value that may be absent. It spares you repeated `null` checks: see
  [Why use Optional?](./why-optional)
- [`Result`](./result) holds either a result or the error that explains why there is none: see
  [Why use Result?](./why-result) It is not in version 0.1.0; it comes with the next release.

## Installation

```sh
composer require par/types
```

This also installs [`par/comparison`](/comparison/), which both types use for equality.

## What is in the package

| Type | Purpose |
|---|---|
| [`Optional`](./optional) | Holds a value that may be absent |
| [`Result`](./result) | The outcome of something that can fail: a `Success` or a `Failure` |
| [`NoSuchElementException`](./optional#reading-the-value) | Thrown when you read an absent value of an `Optional` |

`Optional`, `Result`, `Success` and `Failure` are in the `Par\Types` namespace, and `NoSuchElementException` is in `Par\Types\Exception`.
