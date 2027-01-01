# par/types

Generic value types for PHP:

- [`Optional`](./optional) holds a value that may be absent. It spares you repeated `null` checks: see
  [Why use Optional?](./why-optional)
- [`Result`](./result) holds either a result or the error that explains why there is none: see
  [Why use Result?](./why-result)

## Installation

```sh
composer require par/types
```

This also installs [`par/comparison`](/comparison/), which both types use for equality.

## What is in the package

| Type | Purpose |
|---|---|
| [`Optional`](./optional) <Since page="types/optional" /> | Holds a value that may be absent |
| [`Result`](./result) <Since page="types/result" /> | The outcome of something that can fail: a result or an error |
| [`NoSuchElementException`](./optional#reading-the-value) <Since page="types/optional" /> | Thrown when you read a value that is absent, such as the result of a failure |

`Optional` and `Result` are in the `Par\Types` namespace, and `NoSuchElementException` is in `Par\Types\Exception`.
