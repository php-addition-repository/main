# par/types

Generic value types for PHP. The package currently contains one type: [`Optional`](./optional). It spares you
repeated `null` checks: see [Why use Optional?](./why-optional)

## Installation

```sh
composer require par/types
```

This also installs [`par/comparison`](/comparison/), which `Optional` uses for equality.

## What is in the package

| Type | Purpose |
|---|---|
| [`Optional`](./optional) | Holds a value that may be absent |
| [`NoSuchElementException`](./optional#reading-the-value) | Thrown when you read a value that is absent |

`Optional` is in the `Par\Types` namespace, and `NoSuchElementException` is in `Par\Types\Exception`.
