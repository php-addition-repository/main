# par/comparison

Contracts for ordering and equality, and helpers that compare values of any type. They let you compare objects by what they represent
instead of by instance: see [Why equality by value?](./why-equality)

## Installation

```sh
composer require par/comparison
```

## What is in the package

| Type | Purpose |
|---|---|
| [`Comparable`](./ordering) | Contract for objects that can be ordered |
| [`Order`](./ordering#the-order-enum) | Enum with the result of a comparison |
| [`IncomparableException`](./ordering#unsupported-values) | Thrown when two values cannot be compared |
| [`Equable`](./equality) | Contract for objects that define their own equality |
| [`Values`](./values) | Helpers that determine equality between values of any type |

All types are in the `Par\Comparison` namespace, except `IncomparableException`, which is in
`Par\Comparison\Exception`.

## Ordering or equality?

Implement `Comparable` when one object can come before another, such as a version or a priority. Implement `Equable` when
two instances can represent the same thing, such as an identifier or an amount of money. A class can implement both.
